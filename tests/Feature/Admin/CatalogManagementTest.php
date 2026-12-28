<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_product_can_be_created_with_images_and_opening_stock(): void
    {
        $this->post(route('admin.products.store'), $this->productData(['images' => [UploadedFile::fake()->image('front.jpg', 300, 300), UploadedFile::fake()->image('back.png', 300, 300)]]))
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame([125050, 150000, 12], [$product->base_price, $product->compare_price, $product->stock_quantity]);
        $this->assertSame('brass-lamp', $product->slug);
        $this->assertSame(['Material' => 'Brass', 'Size' => '20 cm'], $product->specifications);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $product->images->each(fn (ProductImage $image) => Storage::disk('public')->assertExists($image->path));
        $this->assertSame(12, InventoryMovement::sole()->quantity);
        $this->get($product->url())->assertOk()->assertSee('Brass lamp');
    }

    public function test_product_validation_rejects_bad_input_and_keeps_rupees_in_the_form(): void
    {
        $existing = Product::factory()->create(['sku' => 'TAKEN']);

        $this->from(route('admin.products.create'))->post(route('admin.products.store'), $this->productData([
            'sku' => 'TAKEN', 'base_price' => '10.999', 'compare_price' => '5', 'category_id' => 999,
            'images' => [UploadedFile::fake()->create('shell.php', 5, 'text/x-php')],
        ]))->assertSessionHasErrors(['sku', 'base_price', 'category_id', 'images.0']);

        $this->assertSame('10.999', session()->getOldInput('base_price'));
        $this->assertSame(1, Product::count());
        $this->assertModelExists($existing);
    }

    public function test_product_edit_does_not_touch_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 7]);

        $this->put(route('admin.products.update', $product), $this->productData(['sku' => $product->sku, 'opening_stock' => 500, 'stock_quantity' => 500]))->assertSessionHasNoErrors();

        $this->assertSame('Brass lamp', $product->fresh()->name);
        $this->assertSame(7, $product->fresh()->stock_quantity);
    }

    public function test_archiving_hides_a_product_and_keeps_its_orders(): void
    {
        $item = OrderItem::factory()->create(['product_id' => Product::factory()->create()->id]);

        $this->delete(route('admin.products.destroy', $item->product_id));

        $this->assertSame('archived', $item->product->fresh()->status);
        $this->assertModelExists($item);
        $this->get($item->product->url())->assertNotFound();
    }

    public function test_deleting_the_main_image_promotes_another_and_keeps_files_used_by_orders(): void
    {
        $product = Product::factory()->create();
        $main = ProductImage::factory()->for($product)->create(['path' => 'products/main.jpg', 'is_primary' => true, 'sort_order' => 1]);
        $second = ProductImage::factory()->for($product)->create(['path' => 'products/second.jpg', 'is_primary' => false, 'sort_order' => 2]);
        Storage::disk('public')->put('products/main.jpg', 'x');
        OrderItem::factory()->create(['product_id' => $product->id, 'image' => 'products/main.jpg']);

        $this->delete(route('admin.products.images.destroy', [$product, $main]))->assertSessionHas('success');

        $this->assertTrue($second->fresh()->is_primary);
        Storage::disk('public')->assertExists('products/main.jpg');
        $this->delete(route('admin.products.images.destroy', [Product::factory()->create(), $second]))->assertNotFound();
    }

    public function test_variants_drive_product_price_and_stock(): void
    {
        $product = Product::factory()->create(['base_price' => 90000, 'stock_quantity' => 4]);

        $this->post(route('admin.variants.store', $product), $this->variantData(['sku' => 'V-1', 'price' => '500', 'opening_stock' => 3]));
        $this->post(route('admin.variants.store', $product), $this->variantData(['sku' => 'V-2', 'price' => '400', 'opening_stock' => 6]));
        $product->refresh();
        $this->assertSame([true, 40000, 9], [$product->has_variants, $product->base_price, $product->stock_quantity]);

        $this->assertSame(['Size' => 'M'], ProductVariant::where('sku', 'V-1')->sole()->getAttribute('attributes'));
        $cheaper = ProductVariant::where('sku', 'V-2')->sole();
        $this->delete(route('admin.variants.destroy', $cheaper));
        $this->assertFalse($cheaper->fresh()->is_active, 'A variant with stock is deactivated, not deleted.');
        $this->assertSame([50000, 3], [$product->fresh()->base_price, $product->fresh()->stock_quantity]);

        $this->delete(route('admin.variants.destroy', ProductVariant::where('sku', 'V-1')->sole()));
        $this->assertSame(0, $product->fresh()->stock_quantity, 'Without active variants nothing can be sold.');
        $this->assertTrue($product->fresh()->has_variants);
    }

    public function test_stock_adjustments_are_recorded_and_cannot_go_negative(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);

        $this->post(route('admin.inventory.adjust', $product), ['type' => 'adjustment', 'quantity' => -2, 'reason' => 'Broken in store'])->assertSessionHas('success');
        $this->post(route('admin.inventory.adjust', $product), ['type' => 'adjustment', 'quantity' => -9, 'reason' => 'Too many'])->assertSessionHasErrors('quantity');

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $movement = InventoryMovement::sole();
        $this->assertSame([-2, 5, 3, auth()->id()], [$movement->quantity, $movement->stock_before, $movement->stock_after, $movement->user_id]);
    }

    public function test_inventory_filter_lists_low_stock_only(): void
    {
        $low = Product::factory()->create(['stock_quantity' => 2, 'low_stock_threshold' => 5]);
        $fine = Product::factory()->create(['stock_quantity' => 50, 'low_stock_threshold' => 5]);

        $this->get(route('admin.inventory.index', ['status' => 'low']))->assertSee($low->name)->assertDontSee($fine->name);
    }

    public function test_category_rules(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Kitchen', 'slug' => '', 'is_active' => 1, 'is_featured' => 0, 'sort_order' => 1])->assertSessionHasNoErrors();
        $parent = Category::where('slug', 'kitchen')->sole();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $this->put(route('admin.categories.update', $parent), ['name' => 'Kitchen', 'slug' => 'kitchen', 'parent_id' => $child->id, 'is_active' => 1, 'is_featured' => 0, 'sort_order' => 1])->assertSessionHasErrors('parent_id');
        $this->delete(route('admin.categories.destroy', $parent))->assertSessionHas('error');
        $this->delete(route('admin.categories.destroy', $child))->assertSessionHas('success');
        $this->assertModelExists($parent);
        $this->assertModelMissing($child);
    }

    public function test_brand_with_products_cannot_be_deleted(): void
    {
        $brand = Brand::factory()->create();
        $product = Product::factory()->for($brand)->create();

        $this->delete(route('admin.brands.destroy', $brand))->assertSessionHas('error');

        $this->assertSame($brand->id, $product->fresh()->brand_id);
    }

    public function test_approving_a_review_updates_the_rating_and_rejecting_reverts_it(): void
    {
        $product = Product::factory()->create();
        $review = Review::factory()->for($product)->create(['rating' => 4, 'is_approved' => false, 'approved_by' => null, 'comment' => 'Solid and useful item']);

        $this->patch(route('admin.reviews.update', $review), ['approve' => 1]);
        $this->assertSame(1, $product->fresh()->rating_count);
        $this->get($product->url())->assertSee('Solid and useful item');

        $this->patch(route('admin.reviews.update', $review), ['approve' => 0]);
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    private function productData(array $changes = []): array
    {
        return [
            'category_id' => Category::factory()->create()->id, 'name' => 'Brass lamp', 'slug' => '', 'sku' => 'LAMP-1', 'base_price' => '1250.50', 'compare_price' => '1500',
            'opening_stock' => 12, 'low_stock_threshold' => 3, 'specifications' => "Material: Brass\nSize: 20 cm\nnonsense", 'status' => 'published',
            'is_active' => 1, 'is_featured' => 0, 'is_new' => 0, 'is_best_seller' => 0, ...$changes,
        ];
    }

    private function variantData(array $changes): array
    {
        return ['name' => 'Size '.$changes['sku'], 'low_stock_threshold' => 1, 'options' => 'Size: M', 'is_active' => 1, ...$changes];
    }
}

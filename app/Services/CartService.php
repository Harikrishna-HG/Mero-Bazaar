<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const SESSION_TOKEN_KEY = 'cart_token';

    public function sessionToken(): string
    {
        $token = session(self::SESSION_TOKEN_KEY);
        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            session([self::SESSION_TOKEN_KEY => $token]);
        }

        return $token;
    }

    public function currentCart(bool $create = true): ?Cart
    {
        $userId = Auth::id();
        if ($userId !== null) {
            if ($create) {
                return Cart::firstOrCreate(['user_id' => $userId], ['session_id' => null]);
            }

            return Cart::where('user_id', $userId)->first();
        }

        if (! $create && ! session()->has(self::SESSION_TOKEN_KEY)) {
            return null;
        }

        $token = $this->sessionToken();

        return Cart::whereNull('user_id')->where('session_id', $token)->first()
            ?? ($create ? Cart::create(['user_id' => null, 'session_id' => $token]) : null);
    }

    public function addItem(int $productId, ?int $variantId = null, int $quantity = 1): CartItem
    {
        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be between 1 and 99.']);
        }

        $product = Product::with('activeVariants')->findOrFail($productId);

        if (! $product->is_active || $product->status !== 'published') {
            throw ValidationException::withMessages(['product' => 'This product is not available for purchase.']);
        }

        $variant = null;
        if ($variantId !== null) {
            $variant = $product->activeVariants->firstWhere('id', $variantId);
            if (! $variant) {
                throw ValidationException::withMessages(['variant' => 'The selected variant is invalid or unavailable.']);
            }
        } elseif ($product->has_variants) {
            throw ValidationException::withMessages(['variant' => 'Please select a product option before adding to cart.']);
        }

        $unitPrice = $variant ? (int) $variant->price : (int) $product->base_price;
        $stock = $variant ? (int) $variant->stock_quantity : (int) $product->stock_quantity;
        $variantKey = $variant?->id;

        $cart = $this->currentCart(true);

        return DB::transaction(function () use ($cart, $product, $variantKey, $unitPrice, $stock, $quantity): CartItem {
            $query = $cart->items()
                ->where('product_id', $product->id)
                ->where(fn ($q) => $variantKey === null ? $q->whereNull('product_variant_id') : $q->where('product_variant_id', $variantKey));

            $existing = $query->first();
            $targetQty = ($existing ? (int) $existing->quantity : 0) + $quantity;

            if ($targetQty > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Only '.$stock.' unit(s) available in stock for this item.',
                ]);
            }

            if ($existing) {
                $existing->update(['quantity' => $targetQty, 'unit_price' => $unitPrice]);

                return $existing->fresh(['product', 'variant']);
            }

            return $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variantKey,
                'quantity' => $targetQty,
                'unit_price' => $unitPrice,
            ]);
        });
    }

    public function updateQuantity(int $cartItemId, int $quantity): CartItem
    {
        $item = $this->ownedItem($cartItemId);

        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be between 1 and 99.']);
        }

        $product = $item->product;
        if (! $product || ! $product->is_active || $product->status !== 'published') {
            throw ValidationException::withMessages(['quantity' => 'This product is no longer available.']);
        }

        $variant = $item->variant;
        if ($product->has_variants && (! $variant || ! $variant->is_active)) {
            throw ValidationException::withMessages(['quantity' => 'The selected option is no longer available.']);
        }

        $unitPrice = $variant && $variant->is_active ? (int) $variant->price : (int) $product->base_price;
        $stock = $variant ? (int) $variant->stock_quantity : (int) $product->stock_quantity;

        if ($quantity > $stock) {
            throw ValidationException::withMessages(['quantity' => 'Only '.$stock.' unit(s) available in stock.']);
        }

        $item->update(['quantity' => $quantity, 'unit_price' => $unitPrice]);

        return $item->fresh(['product', 'variant']);
    }

    public function removeItem(int $cartItemId): void
    {
        $this->ownedItem($cartItemId)->delete();
    }

    public function clear(?Cart $cart = null): void
    {
        $cart ??= $this->currentCart(false);
        if ($cart) {
            $cart->items()->delete();
        }
    }

    /**
     * Merge guest session cart into authenticated user's cart without duplicates.
     */
    public function mergeSessionCartIntoUserCart(int $userId): void
    {
        $token = session(self::SESSION_TOKEN_KEY);
        if (! is_string($token) || $token === '') {
            return;
        }

        DB::transaction(function () use ($token, $userId): void {
            $guestCart = Cart::whereNull('user_id')->where('session_id', $token)->with('items')->first();
            if (! $guestCart) {
                return;
            }

            $userCart = Cart::firstOrCreate(['user_id' => $userId], ['session_id' => null]);
            $userCart->load('items');

            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;
                if (! $product || ! $product->is_active || $product->status !== 'published') {
                    continue;
                }

                $variant = $guestItem->product_variant_id
                    ? ProductVariant::whereKey($guestItem->product_variant_id)->where('product_id', $product->id)->first()
                    : null;

                if ($guestItem->product_variant_id && (! $variant || ! $variant->is_active)) {
                    continue;
                }

                $stock = $variant ? (int) $variant->stock_quantity : (int) $product->stock_quantity;
                $price = $variant ? (int) $variant->price : (int) $product->base_price;

                $existing = $userCart->items->first(fn (CartItem $i) => (int) $i->product_id === (int) $product->id
                    && ($i->product_variant_id !== null ? (int) $i->product_variant_id : null) === ($variant?->id !== null ? (int) $variant->id : null)
                );

                $combined = ($existing ? (int) $existing->quantity : 0) + (int) $guestItem->quantity;
                $finalQty = min($combined, max(1, $stock));

                if ($finalQty < 1 || $stock < 1) {
                    continue;
                }

                if ($existing) {
                    $existing->update(['quantity' => $finalQty, 'unit_price' => $price]);
                } else {
                    $created = $userCart->items()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'quantity' => $finalQty,
                        'unit_price' => $price,
                    ]);
                    $userCart->items->push($created);
                }
            }

            $guestCart->items()->delete();
            $guestCart->delete();
        });

        session()->forget(self::SESSION_TOKEN_KEY);
    }

    public function ownedItem(int $cartItemId): CartItem
    {
        $cart = $this->currentCart(false);
        if (! $cart) {
            throw (new ModelNotFoundException)->setModel(CartItem::class, [$cartItemId]);
        }

        return $cart->items()->whereKey($cartItemId)->firstOrFail();
    }

    /**
     * @return Collection<int, CartItem>
     */
    public function items(bool $refreshPrices = true): Collection
    {
        $cart = $this->currentCart(false);
        if (! $cart) {
            return collect();
        }

        $items = $cart->items()->with(['product.images', 'product.category', 'variant'])->orderBy('id')->get();

        if ($refreshPrices) {
            foreach ($items as $item) {
                $serverPrice = $item->variant && $item->variant->is_active
                    ? (int) $item->variant->price
                    : (int) ($item->product?->base_price ?? 0);

                if ((int) $item->unit_price !== $serverPrice && $item->product) {
                    $item->update(['unit_price' => $serverPrice]);
                }
                $item->setAttribute('unit_price', $serverPrice);
            }
        }

        return $items;
    }

    public function subtotal(?Collection $items = null): int
    {
        $items ??= $this->items(false);

        return (int) $items->sum(fn (CartItem $item) => $item->unitPrice() * (int) $item->quantity);
    }

    public function itemCount(): int
    {
        $cart = $this->currentCart(false);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function wishlistCount(): int
    {
        if (! Auth::check()) {
            return 0;
        }

        return (int) Auth::user()->wishlistItems()->count();
    }
}

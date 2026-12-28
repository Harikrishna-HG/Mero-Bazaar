<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * A customer may review a product once, and only after an order containing it was delivered.
     */
    public function eligibleOrderItem(User $user, Product $product): ?OrderItem
    {
        if ($user->reviews()->where('product_id', $product->id)->exists()) {
            return null;
        }

        return OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::Delivered->value))
            ->latest('id')
            ->first();
    }

    /** @param  array{rating: int, title?: ?string, comment: string}  $data */
    public function submit(User $user, Product $product, array $data): Review
    {
        $orderItem = $this->eligibleOrderItem($user, $product);
        if (! $orderItem) {
            throw ValidationException::withMessages([
                'review' => 'You can review a product once, after it has been delivered to you.',
            ]);
        }

        $review = $user->reviews()->create([
            ...$data,
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'is_verified_purchase' => true,
            'is_approved' => false,
        ]);
        $this->notifications->reviewSubmitted($review);

        return $review;
    }

    /**
     * Edited reviews return to the moderation queue.
     *
     * @param  array{rating: int, title?: ?string, comment: string}  $data
     */
    public function revise(Review $review, array $data): void
    {
        $review->update([...$data, 'is_approved' => false, 'approved_at' => null, 'approved_by' => null]);
        Review::recalculateProductRating((int) $review->product_id);
        $this->notifications->reviewSubmitted($review);
    }

    public function moderate(Review $review, bool $approve, User $admin): void
    {
        $review->update([
            'is_approved' => $approve,
            'approved_at' => $approve ? now() : null,
            'approved_by' => $admin->id,
        ]);
        Review::recalculateProductRating((int) $review->product_id);
        log_activity($approve ? 'review.approved' : 'review.rejected', $review, 'Review moderated');
        $this->notifications->reviewModerated($review);
    }

    public function delete(Review $review): void
    {
        $productId = (int) $review->product_id;
        $review->delete();
        Review::recalculateProductRating($productId);
    }
}

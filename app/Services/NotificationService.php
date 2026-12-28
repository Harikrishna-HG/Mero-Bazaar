<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContactMessageReceivedNotification;
use App\Notifications\LowStockNotification;
use App\Notifications\NewOrderAdminNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\OutOfStockNotification;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\PaymentReceivedAdminNotification;
use App\Notifications\PaymentVerifiedNotification;
use App\Notifications\RefundStatusNotification;
use App\Notifications\ReturnStatusNotification;
use App\Notifications\ReviewModeratedNotification;
use App\Notifications\ReviewSubmittedNotification;
use App\Notifications\SecurityAlertNotification;
use App\Notifications\StoreNotification;
use App\Notifications\WelcomeNotification;
use App\Support\Money;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function welcome(User $user): void
    {
        $user->notify(new WelcomeNotification(
            title: 'Welcome to Mero Bazaar!',
            message: 'Your account is ready. Explore thousands of products across Nepal — Your Market, Your Choice.',
            actionUrl: safe_route('shop.index', absolute: false),
            actionText: 'Start Shopping',
            category: 'marketing',
            mandatory: false,
            icon: 'sparkles',
            level: 'success',
        ));
    }

    public function securityAlert(User $user, string $title, string $message, ?string $actionUrl = null): void
    {
        $user->notify(new SecurityAlertNotification(
            title: $title,
            message: $message,
            actionUrl: $actionUrl,
            actionText: 'Review Account',
            category: 'security',
            mandatory: true,
            icon: 'shield',
            level: 'warning',
        ));
    }

    public function orderPlaced(Order $order): void
    {
        $orderUrl = $order->user_id
            ? safe_route('account.orders.show', $order, false)
            : safe_route('order-tracking', absolute: false);

        $this->toUserModel($order->user, new OrderPlacedNotification(
            title: 'Order '.$order->order_number.' Placed',
            message: 'We received your order of '.Money::format((int) $order->total_amount).'. Payment method: '.strtoupper((string) $order->payment_method).'.',
            actionUrl: $orderUrl,
            actionText: 'View Order',
            category: 'order',
            mandatory: true,
            icon: 'shopping-bag',
            level: 'success',
        ));

        $this->toAdmins(new NewOrderAdminNotification(
            title: 'New Order '.$order->order_number,
            message: $order->customer_name.' placed an order worth '.Money::format((int) $order->total_amount).' via '.strtoupper((string) $order->payment_method).'.',
            actionUrl: safe_route('admin.orders.show', $order, false),
            actionText: 'Manage Order',
            category: 'order',
            mandatory: true,
            icon: 'shopping-bag',
            level: 'info',
        ), 'alert_new_orders');
    }

    public function paymentVerified(Order $order, PaymentTransaction $transaction): void
    {
        $orderUrl = $order->user_id ? safe_route('account.orders.show', $order, false) : safe_route('order-tracking', absolute: false);

        $this->toUserModel($order->user, new PaymentVerifiedNotification(
            title: 'Payment Successful for '.$order->order_number,
            message: 'We verified your payment of '.Money::format((int) $transaction->amount).' via '.$transaction->gateway?->name.'. Your order is confirmed.',
            actionUrl: $orderUrl,
            actionText: 'View Order',
            category: 'payment',
            mandatory: true,
            icon: 'check-circle',
            level: 'success',
        ));

        $this->toAdmins(new PaymentReceivedAdminNotification(
            title: 'Payment Verified: '.$order->order_number,
            message: 'Received '.Money::format((int) $transaction->amount).' via '.$transaction->gateway?->name.' for order '.$order->order_number.'.',
            actionUrl: safe_route('admin.payments.show', $transaction, false),
            actionText: 'View Transaction',
            category: 'payment',
            mandatory: true,
            icon: 'banknotes',
            level: 'success',
        ), 'alert_payments');
    }

    public function paymentFailed(Order $order, PaymentTransaction $transaction, string $reason): void
    {
        $this->toUserModel($order->user, new PaymentFailedNotification(
            title: 'Payment Not Completed — '.$order->order_number,
            message: 'Your payment attempt via '.$transaction->gateway?->name.' could not be verified ('.$reason.'). You can retry from your order page.',
            actionUrl: safe_route('payment.show', $order->order_number, false),
            actionText: 'Retry Payment',
            category: 'payment',
            mandatory: true,
            icon: 'exclamation-triangle',
            level: 'warning',
        ));

        $this->toAdmins(new PaymentFailedNotification(
            title: 'Failed Payment: '.$order->order_number,
            message: 'A '.$transaction->gateway?->name.' payment of '.Money::format((int) $transaction->amount).' failed ('.$reason.').',
            actionUrl: safe_route('admin.payments.show', $transaction, false),
            actionText: 'View Transaction',
            category: 'payment',
            mandatory: false,
            icon: 'exclamation-triangle',
            level: 'warning',
        ), 'alert_payments');
    }

    public function customerRegistered(User $customer): void
    {
        $this->toAdmins(new StoreNotification(
            title: 'New Customer Registered',
            message: $customer->name.' created a customer account.',
            actionUrl: safe_route('admin.customers.show', $customer, false),
            actionText: 'View Customer',
            category: 'general',
            icon: 'user-plus',
        ), 'alert_registrations');
    }

    public function returnRequested(ReturnRequest $return): void
    {
        $return->loadMissing('user', 'order');
        $this->returnUpdated($return);

        $this->toAdmins(new ReturnStatusNotification(
            title: 'Return Request '.$return->return_number,
            message: $return->user?->name.' requested a '.$return->resolution.' for order '.$return->order?->order_number.'.',
            actionUrl: safe_route('admin.returns.show', $return, false),
            actionText: 'Review Request',
            category: 'order',
            mandatory: true,
            icon: 'arrow-uturn-left',
            level: 'warning',
        ));
    }

    public function orderStatusChanged(Order $order, string $previousStatus): void
    {
        $orderUrl = $order->user_id ? safe_route('account.orders.show', $order, false) : safe_route('order-tracking', absolute: false);
        $tracking = $order->shipment?->tracking_number ? ' Tracking reference: '.$order->shipment->tracking_number.'.' : '';

        $this->toUserModel($order->user, new OrderStatusChangedNotification(
            title: 'Order '.$order->order_number.' is now '.$order->statusLabel(),
            message: 'Your order status changed from '.$previousStatus.' to '.$order->statusLabel().'.'.$tracking,
            actionUrl: $orderUrl,
            actionText: 'Track Order',
            category: 'order',
            mandatory: true,
            icon: 'truck',
            level: $order->status === 'cancelled' ? 'warning' : 'info',
        ));
    }

    public function orderCancelled(Order $order, ?string $reason = null): void
    {
        $orderUrl = $order->user_id ? safe_route('account.orders.show', $order, false) : safe_route('order-tracking', absolute: false);

        $this->toUserModel($order->user, new OrderCancelledNotification(
            title: 'Order '.$order->order_number.' Cancelled',
            message: 'Your order has been cancelled'.($reason ? ': '.$reason : '.'),
            actionUrl: $orderUrl,
            actionText: 'View Order',
            category: 'order',
            mandatory: true,
            icon: 'x-circle',
            level: 'warning',
        ));

        $this->toAdmins(new OrderCancelledNotification(
            title: 'Order Cancelled: '.$order->order_number,
            message: 'Order by '.$order->customer_name.' was cancelled'.($reason ? ' — '.$reason : '.'),
            actionUrl: safe_route('admin.orders.show', $order, false),
            actionText: 'View Order',
            category: 'order',
            mandatory: true,
            icon: 'x-circle',
            level: 'warning',
        ));
    }

    public function refundUpdated(Refund $refund): void
    {
        $order = $refund->order;
        $statusText = ucfirst((string) $refund->status);
        $this->toUserModel($order?->user, new RefundStatusNotification(
            title: 'Refund '.$refund->refund_number.': '.$statusText,
            message: 'Your refund of '.Money::format((int) $refund->amount).' for order '.$order?->order_number.' is '.$refund->status.'.',
            actionUrl: $order ? safe_route('account.orders.show', $order, false) : null,
            actionText: 'View Order',
            category: 'payment',
            mandatory: true,
            icon: 'receipt-refund',
            level: $refund->status === 'completed' ? 'success' : ($refund->status === 'failed' ? 'danger' : 'info'),
        ));
    }

    public function returnUpdated(ReturnRequest $return): void
    {
        $return->loadMissing('user');
        $user = $return->user;
        if ($user) {
            $user->notify(new ReturnStatusNotification(
                title: 'Return '.$return->return_number.' — '.$return->statusLabel(),
                message: 'Your return request status is now '.$return->statusLabel().'.',
                actionUrl: safe_route('account.returns.show', $return, false),
                actionText: 'View Return',
                category: 'order',
                mandatory: true,
                icon: 'arrow-uturn-left',
                level: $return->status === 'approved' ? 'success' : 'info',
            ));
        }
    }

    public function lowStock(Product $product, ?ProductVariant $variant = null): void
    {
        $label = $variant ? $product->name.' ('.$variant->attributesLabel().')' : $product->name;
        $stock = $variant ? $variant->stock_quantity : $product->stock_quantity;

        $this->toAdmins(new LowStockNotification(
            title: 'Low Stock Alert: '.$product->sku,
            message: $label.' is running low ('.$stock.' units remaining).',
            actionUrl: safe_route('admin.inventory.index', ['search' => $product->sku], false),
            actionText: 'Restock Now',
            category: 'product',
            mandatory: false,
            icon: 'exclamation',
            level: 'warning',
        ), 'alert_low_stock');
    }

    public function outOfStock(Product $product, ?ProductVariant $variant = null): void
    {
        $label = $variant ? $product->name.' ('.$variant->attributesLabel().')' : $product->name;

        $this->toAdmins(new OutOfStockNotification(
            title: 'Out of Stock: '.$product->sku,
            message: $label.' is now out of stock. Customers cannot purchase it until restocked.',
            actionUrl: safe_route('admin.inventory.index', ['search' => $product->sku], false),
            actionText: 'Restock Now',
            category: 'product',
            mandatory: false,
            icon: 'exclamation-circle',
            level: 'danger',
        ), 'alert_low_stock');
    }

    public function reviewSubmitted(Review $review): void
    {
        $this->toAdmins(new ReviewSubmittedNotification(
            title: 'New Product Review Pending Approval',
            message: $review->user?->name.' rated '.$review->product?->name.' '.$review->rating.'/5 stars.',
            actionUrl: safe_route('admin.reviews.index', ['status' => 'pending'], false),
            actionText: 'Moderate Reviews',
            category: 'product',
            mandatory: false,
            icon: 'star',
            level: 'info',
        ), 'alert_reviews');
    }

    public function reviewModerated(Review $review): void
    {
        $review->loadMissing('user', 'product');
        if (! $review->user) {
            return;
        }

        $review->user->notify(new ReviewModeratedNotification(
            title: $review->is_approved ? 'Your Review is Now Live' : 'Review Update',
            message: $review->is_approved
                ? 'Thank you! Your review for '.$review->product?->name.' has been published.'
                : 'Your review for '.$review->product?->name.' was not approved for publication.',
            actionUrl: $review->product ? safe_route('products.show', $review->product->slug, false) : null,
            actionText: 'View Product',
            category: 'product',
            mandatory: false,
            icon: 'star',
            level: $review->is_approved ? 'success' : 'info',
        ));
    }

    public function contactMessageReceived(ContactMessage $message): void
    {
        $this->toAdmins(new ContactMessageReceivedNotification(
            title: 'New Contact Message: '.$message->subject,
            message: $message->name.' ('.$message->email.') sent a message: '.mb_strimwidth($message->message, 0, 120, '...'),
            actionUrl: safe_route('admin.contact-messages.show', $message, false),
            actionText: 'View Message',
            category: 'general',
            mandatory: false,
            icon: 'envelope',
            level: 'info',
        ));
    }

    public function sendToUser(User $user, StoreNotification $notification): void
    {
        $user->notify($notification);
    }

    public function sendToAdmins(StoreNotification $notification): void
    {
        $admins = User::admins()->active()->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, $notification);
        }
    }

    private function toUserModel(?User $user, StoreNotification $notification): void
    {
        if ($user && $user->exists) {
            $user->notify($notification);
        }
    }

    /**
     * Operational alerts carry a settings key so the store can switch them off; alerts
     * without a key (cancellations, returns, payment reviews) are always delivered.
     */
    private function toAdmins(StoreNotification $notification, ?string $settingKey = null): void
    {
        if ($settingKey !== null && ! settings()->boolean($settingKey, true)) {
            return;
        }

        $this->sendToAdmins($notification);
    }
}

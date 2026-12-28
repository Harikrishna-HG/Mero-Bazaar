<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use App\Support\Tax;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutService
{
    public const IDEMPOTENCY_SESSION_KEY = 'checkout_idempotency_key';

    public function __construct(
        private CartService $cart,
        private InventoryService $inventory,
        private CouponService $coupons,
        private ShippingService $shipping,
        private NotificationService $notifications,
        private PaymentManager $paymentManager,
    ) {}

    public function generateIdempotencyKey(): string
    {
        $key = session(self::IDEMPOTENCY_SESSION_KEY);
        if (! is_string($key) || $key === '') {
            $key = (string) Str::uuid();
            session([self::IDEMPOTENCY_SESSION_KEY => $key]);
        }

        return $key;
    }

    public function rotateIdempotencyKey(): string
    {
        $key = (string) Str::uuid();
        session([self::IDEMPOTENCY_SESSION_KEY => $key]);

        return $key;
    }

    /**
     * Place an order from the current user's cart using server-side prices and totals.
     *
     * Expected $data keys:
     *  - address_id (optional saved address owned by user)
     *  - full_name, phone, province, district, municipality, ward_number, street, landmark?, postal_code? (when address_id omitted)
     *  - shipping_method_id (required)
     *  - payment_method ('cod', 'esewa', 'khalti')
     *  - coupon_code (optional)
     *  - notes (optional customer note)
     *  - save_address (optional bool)
     */
    public function placeOrder(User $user, array $data, ?string $idempotencyKey = null): Order
    {
        $idempotencyKey = $idempotencyKey ?: $this->generateIdempotencyKey();

        $existing = Order::with('items')->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            if ((int) $existing->user_id !== (int) $user->id) {
                throw ValidationException::withMessages(['checkout' => 'Duplicate checkout request detected.']);
            }

            $this->rememberOrderAccess($existing);

            return $existing;
        }

        $items = $this->cart->items(true);
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your shopping cart is empty.']);
        }

        $subtotal = 0;
        foreach ($items as $item) {
            if (! $item->product || ! $item->product->is_active || $item->product->status !== 'published') {
                throw ValidationException::withMessages(['cart' => 'One or more items in your cart are no longer available.']);
            }
            if ($item->product->has_variants && (! $item->variant || ! $item->variant->is_active)) {
                throw ValidationException::withMessages(['cart' => 'Please choose a valid option for '.$item->product->name.'.']);
            }
            $subtotal += $item->unitPrice() * (int) $item->quantity;
        }

        // Validate coupon BEFORE creating order (outside transaction read is fine, re-checked & redeemed inside).
        $couponCode = strtoupper(trim((string) ($data['coupon_code'] ?? session('checkout_coupon', ''))));
        $couponResult = ['valid' => false, 'coupon' => null, 'discount' => 0];
        if ($couponCode !== '') {
            $couponResult = $this->coupons->check($couponCode, (int) $user->id, $subtotal);
            if (! $couponResult['valid']) {
                throw ValidationException::withMessages(['coupon_code' => $couponResult['message']]);
            }
        }

        $discount = (int) $couponResult['discount'];
        /** @var ?Coupon $coupon */
        $coupon = $couponResult['coupon'];

        $address = $this->resolveAddressSnapshot($user, $data);
        $province = (string) $address['province'];
        $district = (string) $address['district'];

        $methodId = (int) ($data['shipping_method_id'] ?? 0);
        $quote = $this->shipping->quoteForMethod($methodId, $province, $district, $subtotal - $discount);
        if ($quote === null) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'The selected shipping method is not available for your delivery address.',
            ]);
        }

        $shippingAmount = (int) $quote['amount'];
        $taxable = max(0, $subtotal - $discount);
        $taxAmount = Tax::on($taxable);
        $totalAmount = $taxable + $taxAmount + $shippingAmount;

        $paymentCode = strtolower(trim((string) ($data['payment_method'] ?? $data['payment_gateway'] ?? '')));
        if (! in_array($paymentCode, ['cod', 'esewa', 'khalti'], true) || ! $this->paymentManager->isAvailable($paymentCode)) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method is currently unavailable. Please choose another method.',
            ]);
        }

        /** @var PaymentGateway $gatewayModel */
        $gatewayModel = PaymentGateway::where('code', $paymentCode)->where('is_enabled', true)->firstOrFail();

        $isCod = $paymentCode === 'cod';

        try {
            $order = DB::transaction(function () use (
                $user, $data, $items, $subtotal, $discount, $coupon, $address, $quote, $shippingAmount,
                $taxAmount, $totalAmount, $paymentCode, $gatewayModel, $isCod, $idempotencyKey
            ): Order {
                $orderNumber = $this->generateOrderNumber();

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $user->id,
                    'customer_name' => $address['full_name'],
                    'customer_email' => $user->email,
                    'customer_phone' => $address['phone'],
                    'shipping_address' => $address,
                    'billing_address' => $address,
                    'shipping_method_id' => $quote['shipping_method_id'],
                    'shipping_method_name' => $quote['name'],
                    'shipping_zone_id' => $quote['shipping_zone_id'],
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'shipping_amount' => $shippingAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'currency' => 'NPR',
                    'status' => $isCod ? OrderStatus::Confirmed->value : OrderStatus::Pending->value,
                    'payment_status' => PaymentStatus::Pending->value,
                    'payment_method' => $paymentCode,
                    'payment_gateway_id' => $gatewayModel->id,
                    'idempotency_key' => $idempotencyKey,
                    'notes' => $data['notes'] ?? null,
                ]);

                $reservationPayload = [];
                foreach ($items as $item) {
                    $unitPrice = $item->unitPrice();
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'product_name' => $item->product->name,
                        'variant_name' => $item->variant?->name,
                        'sku' => $item->variant?->sku ?? $item->product->sku,
                        'unit_price' => $unitPrice,
                        'quantity' => (int) $item->quantity,
                        'total_price' => $unitPrice * (int) $item->quantity,
                        'attributes' => $item->variant?->attributes,
                        'image' => $item->variant?->image ?: $item->product->images->first()?->path,
                    ]);

                    $reservationPayload[] = [
                        'product_id' => (int) $item->product_id,
                        'product_variant_id' => $item->product_variant_id !== null ? (int) $item->product_variant_id : null,
                        'quantity' => (int) $item->quantity,
                    ];
                }

                $this->inventory->reserveForOrder($order, $reservationPayload);

                if ($coupon) {
                    $this->coupons->redeem($coupon, $order, $discount);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'type' => 'status',
                    'status' => $order->status,
                    'previous_status' => null,
                    'note' => $isCod ? 'Order placed with Cash on Delivery.' : 'Order placed — awaiting online payment.',
                ]);

                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'payment_gateway_id' => $gatewayModel->id,
                    'user_id' => $user->id,
                    'amount' => $totalAmount,
                    'currency' => 'NPR',
                    'status' => TransactionStatus::Pending->value,
                    'transaction_uuid' => 'MB-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4))).'-'.strtoupper(bin2hex(random_bytes(2))),
                    'idempotency_key' => $idempotencyKey,
                ]);

                if ($isCod) {
                    // COD stock deduction is permanent from confirmation; convert reservation immediately
                    // (stock_quantity is NOT decremented a second time).
                    $this->inventory->convertForOrder($order);
                }

                if (! empty($data['save_address']) && empty($data['address_id'])) {
                    $this->saveAddressForUser($user, $address);
                }

                $this->cart->clear($user->cart ?: $this->cart->currentCart(false));

                return $order;
            }, 3);
        } catch (Throwable $e) {
            // Handle race where the same idempotency key was committed concurrently.
            $raceWinner = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($raceWinner && (int) $raceWinner->user_id === (int) $user->id) {
                $this->rememberOrderAccess($raceWinner);

                return $raceWinner->load('items');
            }

            throw $e;
        }

        session()->forget('checkout_coupon');
        $this->rotateIdempotencyKey();
        $this->rememberOrderAccess($order);

        $this->notifications->orderPlaced($order->fresh(['user']));

        return $order->fresh(['items', 'paymentGateway']);
    }

    private function resolveAddressSnapshot(User $user, array $data): array
    {
        if (! empty($data['address_id'])) {
            $address = Address::where('user_id', $user->id)->whereKey((int) $data['address_id'])->first();
            if (! $address) {
                throw ValidationException::withMessages(['address_id' => 'Selected delivery address was not found.']);
            }

            return $address->toSnapshot();
        }

        $required = ['full_name', 'phone', 'province', 'district', 'municipality', 'ward_number', 'street'];
        foreach ($required as $field) {
            if (! isset($data[$field]) || trim((string) $data[$field]) === '') {
                throw ValidationException::withMessages([$field => 'Please provide a complete delivery address ('.str_replace('_', ' ', $field).').']);
            }
        }

        if (! in_array($data['province'], Address::PROVINCES, true)) {
            throw ValidationException::withMessages(['province' => 'Please select a valid province of Nepal.']);
        }

        return [
            'label' => $data['label'] ?? 'Delivery',
            'full_name' => trim((string) $data['full_name']),
            'phone' => trim((string) $data['phone']),
            'province' => trim((string) $data['province']),
            'district' => trim((string) $data['district']),
            'municipality' => trim((string) $data['municipality']),
            'ward_number' => trim((string) $data['ward_number']),
            'street' => trim((string) $data['street']),
            'landmark' => isset($data['landmark']) ? trim((string) $data['landmark']) : null,
            'postal_code' => isset($data['postal_code']) ? trim((string) $data['postal_code']) : null,
        ];
    }

    private function rememberOrderAccess(Order $order): void
    {
        $ids = session()->get('checkout_order_ids', []);
        if (! is_array($ids)) {
            $ids = [];
        }
        $ids[] = (int) $order->id;
        session()->put('checkout_order_ids', array_values(array_unique($ids)));
    }

    private function saveAddressForUser(User $user, array $address): void
    {
        $isFirst = ! $user->addresses()->exists();
        $user->addresses()->create(array_merge($address, ['is_default' => $isFirst]));
    }

    private function generateOrderNumber(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'MB'.now()->format('ymd').strtoupper(bin2hex(random_bytes(4)));
            if (! Order::where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'MB'.now()->format('ymd').strtoupper(Str::random(8));
    }
}

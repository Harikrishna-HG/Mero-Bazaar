<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $address = Address::factory()->make();
        $subtotal = fake()->numberBetween(50000, 800000);
        $shipping = 10000;

        return [
            'order_number' => 'MB-'.now()->format('Ymd').'-'.fake()->unique()->numerify('#####'),
            'user_id' => User::factory(),
            'customer_name' => $address->full_name,
            'customer_email' => fake()->unique()->safeEmail(),
            'customer_phone' => $address->phone,
            'shipping_address' => $address->toSnapshot(),
            'billing_address' => null,
            'shipping_method_id' => ShippingMethod::factory(),
            'shipping_method_name' => 'Standard Delivery',
            'shipping_zone_id' => null,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'coupon_id' => null,
            'coupon_code' => null,
            'shipping_amount' => $shipping,
            'tax_amount' => 0,
            'total_amount' => $subtotal + $shipping,
            'currency' => 'NPR',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'payment_gateway_id' => null,
            'paid_at' => null,
            'idempotency_key' => null,
            'stock_reserved' => false,
            'reserved_until' => null,
            'cancellation_reason' => null,
            'cancelled_at' => null,
            'delivered_at' => null,
            'notes' => null,
            'admin_notes' => null,
        ];
    }

    public function cod(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => 'cod',
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'esewa',
            'paid_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'payment_status' => 'pending',
            'cancellation_reason' => 'Customer requested cancellation.',
            'cancelled_at' => now(),
        ]);
    }
}

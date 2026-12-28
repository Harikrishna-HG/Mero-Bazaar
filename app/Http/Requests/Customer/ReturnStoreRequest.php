<?php

namespace App\Http\Requests\Customer;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReturnStoreRequest extends FormRequest
{
    public const REASONS = ['Damaged or defective', 'Wrong item delivered', 'Not as described', 'Size or fit issue', 'Changed my mind'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(self::REASONS)],
            'description' => ['nullable', 'string', 'max:1000'],
            'resolution' => ['required', 'in:refund,replacement'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:99'],
        ];
    }

    /**
     * Refund value is computed from the stored order items (discount shared proportionally), never from input.
     *
     * @return array{items: array<int, array{order_item_id: int, quantity: int}>, refund_amount: int}
     */
    public function selectedItems(Order $order): array
    {
        $items = [];
        $value = 0;
        foreach ($order->items as $orderItem) {
            $quantity = min((int) $this->input('quantities.'.$orderItem->id, 0), (int) $orderItem->quantity);
            if ($quantity > 0) {
                $items[] = ['order_item_id' => $orderItem->id, 'quantity' => $quantity];
                $value += (int) $orderItem->unit_price * $quantity;
            }
        }

        if ($items === []) {
            throw ValidationException::withMessages(['quantities' => 'Select at least one item to return.']);
        }

        $payable = (int) $order->total_amount - (int) $order->shipping_amount;
        $refund = $order->subtotal > 0 ? intdiv($value * $payable, (int) $order->subtotal) : $value;

        return ['items' => $items, 'refund_amount' => $refund];
    }
}

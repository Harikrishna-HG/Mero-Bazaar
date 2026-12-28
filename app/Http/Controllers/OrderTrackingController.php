<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function create(): View
    {
        return view('orders.track', ['order' => null, 'searched' => false]);
    }

    /**
     * Requires the order number and the matching e-mail or phone. A mismatch gives the same
     * answer as an unknown order so order numbers cannot be probed.
     */
    public function show(Request $request): View
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'contact' => ['required', 'string', 'max:190'],
        ]);
        $contact = mb_strtolower(trim($data['contact']));
        $digits = substr((string) preg_replace('/\D/', '', $contact), -10);

        $order = Order::with(['items', 'shipment', 'statusHistories'])
            ->where('order_number', strtoupper(trim($data['order_number'])))
            ->first();

        $matches = $order !== null && (
            mb_strtolower($order->customer_email) === $contact
            || (strlen($digits) === 10 && str_ends_with((string) preg_replace('/\D/', '', $order->customer_phone), $digits))
        );

        return view('orders.track', ['order' => $matches ? $order : null, 'searched' => true]);
    }
}

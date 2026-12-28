<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => Order::withCount('items')
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['order_number', 'customer_name', 'customer_email', 'customer_phone'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('payment'), fn ($q) => $q->where('payment_status', $request->string('payment')))
                ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
                ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
                ->latest('id')->paginate(20)->withQueryString(),
            'statuses' => collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status) => [$status->value => $status->label()]),
            'paymentStatuses' => collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $status) => [$status->value => $status->label()]),
        ]);
    }

    public function show(Order $order, RefundService $refunds): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['user', 'items.product.images', 'shipment', 'statusHistories.user', 'paymentTransactions.gateway', 'refunds', 'returnRequests']),
            'transitions' => collect($order->statusEnum()->allowedTransitions())
                ->reject(fn (OrderStatus $status): bool => $status === OrderStatus::Cancelled && $order->isPaid())
                ->mapWithKeys(fn (OrderStatus $status) => [$status->value => $status->label()]),
            'refundable' => $refunds->refundableAmount($order),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:190', 'required_if:status,cancelled'],
        ], ['note.required_if' => 'Give a reason when cancelling an order.']);

        $previous = $order->status;
        $this->orders->transitionTo($order, $data['status'], $request->user(), $data['note'] ?? null);
        log_activity('order.status_changed', $order, 'Order '.$order->order_number.' status changed', ['from' => $previous, 'to' => $data['status']]);

        return back()->with('success', 'Order status updated and the customer notified.');
    }

    public function updateShipment(Request $request, Order $order): RedirectResponse
    {
        abort_if(in_array($order->status, [OrderStatus::Cancelled->value, OrderStatus::Returned->value], true), 422, 'This order is closed.');

        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:80'],
            'tracking_number' => ['nullable', 'string', 'max:80'],
            // Delivered and returned follow the order status, so they cannot be set here.
            'status' => ['required', Rule::in(array_diff(Shipment::STATUSES, ['delivered', 'returned']))],
            'estimated_delivery_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($order->status === OrderStatus::Delivered->value) {
            unset($data['status']);
        }

        $order->shipment()->updateOrCreate([], [...$data, 'shipping_method_id' => $order->shipping_method_id]);
        log_activity('order.shipment_updated', $order, 'Shipment details updated for '.$order->order_number);

        return back()->with('success', 'Delivery details saved.');
    }

    public function updateNotes(Request $request, Order $order): RedirectResponse
    {
        $order->update($request->validate(['admin_notes' => ['nullable', 'string', 'max:2000']]));

        return back()->with('success', 'Internal notes saved.');
    }

    public function collectCash(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->status === OrderStatus::Cancelled->value, 422, 'This order is cancelled.');

        $this->orders->markCodCollected($order, $request->user());
        log_activity('order.cod_collected', $order, 'Cash collected for '.$order->order_number, ['amount' => $order->total_amount]);

        return back()->with('success', 'Cash payment recorded.');
    }

    public function switchToCod(Request $request, Order $order): RedirectResponse
    {
        $this->orders->switchToCod($order, $request->user());
        log_activity('order.switched_to_cod', $order, 'Payment method changed to Cash on Delivery');

        return back()->with('success', 'The order is now Cash on Delivery.');
    }

    public function invoice(Order $order, InvoiceService $invoices): Response
    {
        return $invoices->download($order);
    }
}

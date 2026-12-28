<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->string('status'));

        return view('customer.orders.index', [
            'orders' => $request->user()->orders()
                ->with('items.product.images')
                ->when($status, fn ($q) => $q->where('status', $status->value))
                ->latest()->paginate(10)->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'currentStatus' => $status,
        ]);
    }

    public function show(Order $order, OrderService $orders): View
    {
        Gate::authorize('view', $order);

        return view('customer.orders.show', [
            'order' => $order->load(['items.product.images', 'shipment', 'statusHistories', 'paymentTransactions.gateway', 'refunds', 'returnRequests']),
            'canReturn' => $orders->canRequestReturn($order),
        ]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('cancel', $order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:190']]);
        $orders->cancelByCustomer($order, $request->user(), $data['reason']);

        return back()->with('success', 'Your order has been cancelled.');
    }

    public function invoice(Order $order, InvoiceService $invoices): Response
    {
        Gate::authorize('view', $order);

        return $invoices->download($order);
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReturnStoreRequest;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.returns.index', [
            'returns' => $request->user()->returnRequests()->with('order')->latest()->paginate(10),
        ]);
    }

    public function create(Order $order, OrderService $orders): View|RedirectResponse
    {
        Gate::authorize('view', $order);

        if (! $orders->canRequestReturn($order)) {
            return redirect()->route('account.orders.show', $order)->with('error', 'This order is not eligible for a return.');
        }

        return view('customer.returns.create', ['order' => $order->load('items'), 'reasons' => ReturnStoreRequest::REASONS]);
    }

    public function store(ReturnStoreRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('view', $order);
        $selected = $request->selectedItems($order);
        $return = $orders->createReturnRequest($order, $request->user(), [
            ...$request->safe()->only(['reason', 'description', 'resolution']),
            'items' => $selected['items'],
            'refund_amount' => $selected['refund_amount'],
        ]);

        return redirect()->route('account.returns.show', $return)->with('success', 'Your return request was submitted. We will review it shortly.');
    }

    public function show(ReturnRequest $return): View
    {
        Gate::authorize('view', $return);

        return view('customer.returns.show', ['return' => $return->load('order.items')]);
    }
}

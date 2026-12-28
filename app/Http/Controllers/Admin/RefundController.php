<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundRequest;
use App\Models\Order;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Refunds can be created and viewed only. They are financial records, so nothing edits or deletes them.
 */
class RefundController extends Controller
{
    public function __construct(private RefundService $refunds) {}

    public function index(Request $request): View
    {
        return view('admin.refunds.index', [
            'refunds' => Refund::with(['order', 'processor'])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->whereAny(['refund_number', 'gateway_reference'], 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('order', fn ($order) => $order->where('order_number', 'like', '%'.$request->string('q').'%'))))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Order $order): View
    {
        return view('admin.refunds.create', [
            'order' => $order,
            'refundable' => $this->refunds->refundableAmount($order),
            'transactions' => $order->paymentTransactions()->with('gateway')->where('status', 'paid')->latest('id')->get(),
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function store(RefundRequest $request, Order $order): RedirectResponse
    {
        $refund = $this->refunds->create($order, $request->user(), $request->payload());

        return redirect()->route('admin.refunds.show', $refund)->with(
            $refund->status === 'failed' ? 'error' : 'success',
            $refund->status === 'failed' ? 'The gateway did not complete this refund: '.$refund->failure_reason : 'Refund recorded.',
        );
    }

    public function show(Refund $refund): View
    {
        return view('admin.refunds.show', ['refund' => $refund->load(['order', 'paymentTransaction.gateway', 'processor'])]);
    }
}

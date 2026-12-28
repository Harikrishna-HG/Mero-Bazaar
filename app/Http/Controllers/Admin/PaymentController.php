<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Payment records are read-only: they can be re-checked with the gateway but never edited or deleted.
 */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.payments.index', [
            'payments' => PaymentTransaction::with(['order', 'gateway'])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->whereAny(['transaction_uuid', 'pidx', 'gateway_transaction_id'], 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('order', fn ($order) => $order->whereAny(['order_number', 'customer_name', 'customer_email'], 'like', '%'.$request->string('q').'%'))))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('gateway'), fn ($q) => $q->where('payment_gateway_id', $request->integer('gateway')))
                ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
                ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
                ->latest('id')->paginate(20)->withQueryString(),
            'gateways' => PaymentGateway::ordered()->pluck('name', 'id'),
            'statuses' => collect(TransactionStatus::cases())->mapWithKeys(fn (TransactionStatus $status) => [$status->value => ucfirst($status->value)]),
        ]);
    }

    public function show(PaymentTransaction $payment): View
    {
        return view('admin.payments.show', [
            'payment' => $payment->load(['order', 'gateway', 'user', 'events' => fn ($q) => $q->latest('id'), 'refunds']),
            'canRefresh' => $payment->gateway?->code !== 'cod' && ! $payment->isFinalized(),
        ]);
    }

    /**
     * Ask the gateway for the current status. The order only becomes paid if the gateway confirms it.
     */
    public function refresh(PaymentTransaction $payment, PaymentManager $payments): RedirectResponse
    {
        abort_if($payment->gateway?->code === 'cod', 404);

        $status = $payments->refreshStatus($payment);
        log_activity('payment.rechecked', $payment, 'Payment status re-checked', ['result' => $status]);

        return back()->with('info', 'Gateway check finished. Current status: '.$payment->fresh()->statusLabel().'.');
    }
}

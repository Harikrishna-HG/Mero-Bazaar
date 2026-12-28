<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.returns.index', [
            'returns' => ReturnRequest::with(['order', 'user'])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('return_number', 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('order', fn ($order) => $order->whereAny(['order_number', 'customer_name'], 'like', '%'.$request->string('q').'%'))))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(ReturnRequest $return): View
    {
        return view('admin.returns.show', [
            'return' => $return->load(['order.items', 'user', 'reviewer']),
            'actions' => match ($return->status) {
                'requested' => ['approve' => 'Approve', 'reject' => 'Reject', 'cancel' => 'Cancel'],
                'approved' => ['receive' => 'Mark items received', 'cancel' => 'Cancel'],
                'received' => ['refund' => 'Record refund'],
                default => [],
            },
        ]);
    }

    public function update(Request $request, ReturnRequest $return, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'cancel', 'receive', 'refund'])],
            'notes' => ['nullable', 'string', 'max:500', 'required_if:action,refund,reject'],
            'refund_amount' => ['nullable', 'required_if:action,refund', 'numeric', 'gt:0', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
        ], [
            'notes.required_if' => 'Enter the refund reference, or the reason for rejecting.',
        ]);

        $amount = isset($data['refund_amount']) ? Money::fromNumericString((string) $data['refund_amount']) : null;
        $orders->reviewReturn($return, $data['action'], $request->user(), $data['notes'] ?? null, $amount);
        log_activity('return.'.$data['action'], $return, 'Return '.$return->return_number.' updated');

        return back()->with('success', 'Return updated and the customer notified.');
    }
}

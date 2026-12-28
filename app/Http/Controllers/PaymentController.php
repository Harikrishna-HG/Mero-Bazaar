<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentManager $payments,
        private OrderService $orders,
    ) {}

    public function show(Request $request, string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items', 'paymentGateway', 'paymentTransactions.gateway'])
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        $availableGateways = $this->payments->availableGateways();
        $latestTransaction = $order->paymentTransactions()->latest('id')->first();

        return view('payment.show', [
            'order' => $order,
            'availableGateways' => $availableGateways,
            'latestTransaction' => $latestTransaction,
        ]);
    }

    public function initiate(Request $request, string $orderNumber): View|RedirectResponse
    {
        $request->validate([
            'payment_method' => ['nullable', 'string', 'in:esewa,khalti,cod'],
        ]);

        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->authorizeOrderAccess($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('payment.success', $order->order_number)
                ->with('status', 'This order has already been paid.');
        }

        if ($order->status === 'cancelled') {
            return redirect()->route('payment.failure', $order->order_number)
                ->with('error', 'This order has been cancelled. Please place a new order.');
        }

        $code = (string) ($request->input('payment_method') ?: $order->payment_method ?: '');
        if (! $this->payments->isAvailable($code)) {
            return back()->withErrors(['payment_method' => 'The selected payment method is currently unavailable.']);
        }

        if ($code === 'cod') {
            if ($order->payment_method !== 'cod') {
                $this->orders->switchToCod($order, $request->user());
            } else {
                $this->orders->transitionTo($order, 'confirmed', $request->user(), 'Cash on Delivery confirmed.');
            }

            $fresh = $order->fresh();
            $target = Route::has('orders.confirmation')
                ? route('orders.confirmation', $fresh->order_number)
                : route('payment.success', $fresh->order_number);

            return redirect()->to($target)->with('status', 'Cash on Delivery order confirmed. Please pay upon delivery.');
        }

        $transaction = $this->payments->createAttemptForOrder($order, $code);
        $result = $this->payments->initiate($transaction);

        if (! $result->success) {
            return redirect()->route('payment.show', $order->order_number)
                ->withErrors(['payment' => $result->errorMessage ?: 'Payment initiation failed. Please try again.']);
        }

        if ($result->type === 'form' && $result->formAction) {
            return view('payment.esewa-form', [
                'action' => $result->formAction,
                'fields' => $result->formFields,
                'order' => $order->fresh(),
                'transaction' => $transaction->fresh(),
            ]);
        }

        if ($result->type === 'redirect' && $result->paymentUrl) {
            return redirect()->away($result->paymentUrl);
        }

        return redirect()->route('payment.pending', $order->order_number);
    }

    public function refresh(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->authorizeOrderAccess($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('payment.success', $order->order_number);
        }

        $tx = $order->paymentTransactions()
            ->whereIn('status', ['pending', 'initiated', 'failed'])
            ->latest('id')
            ->first();

        if (! $tx) {
            return redirect()->route('payment.show', $order->order_number);
        }

        $outcome = $this->payments->refreshStatus($tx);

        if (in_array($outcome, ['paid', 'already_paid'], true)) {
            return redirect()->route('payment.success', $order->order_number)
                ->with('status', 'Payment verified successfully.');
        }

        if (in_array($outcome, ['late_payment_review', 'duplicate_payment_review', 'refunded'], true)) {
            return redirect()->route('payment.pending', $order->order_number)
                ->with('status', 'Your payment is being reviewed by our team. Please do not pay again.');
        }

        return redirect()->route('payment.show', $order->order_number)
            ->with('status', 'Payment is not confirmed yet. You can retry payment while your stock reservation is active.');
    }

    public function esewaSuccess(Request $request, string $transaction): RedirectResponse
    {
        if (! preg_match('/^[A-Za-z0-9-]+$/', $transaction)) {
            abort(400, 'Invalid transaction reference.');
        }

        $result = $this->payments->handleEsewaSuccess($request->query(), $transaction, $request->ip());

        return $this->redirectForOutcome($result, $request);
    }

    public function esewaFailure(Request $request, string $transaction): RedirectResponse
    {
        if (! preg_match('/^[A-Za-z0-9-]+$/', $transaction)) {
            abort(400, 'Invalid transaction reference.');
        }

        $result = $this->payments->handleEsewaFailure($request->query(), $transaction, $request->ip());

        return $this->redirectForOutcome($result, $request);
    }

    public function khaltiCallback(Request $request): RedirectResponse
    {
        $result = $this->payments->handleKhaltiCallback($request->query(), $request->ip());

        return $this->redirectForOutcome($result, $request);
    }

    public function success(Request $request, string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items', 'paymentGateway', 'paymentTransactions.gateway'])
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return view('payment.success', compact('order'));
    }

    public function failure(Request $request, string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items', 'paymentGateway'])
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return view('payment.failure', compact('order'));
    }

    public function pending(Request $request, string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items', 'paymentGateway'])
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return view('payment.pending', compact('order'));
    }

    public function cancel(Request $request, string $transaction): RedirectResponse
    {
        $tx = PaymentTransaction::query()
            ->where(function ($q) use ($transaction): void {
                $q->where('transaction_uuid', $transaction);
                if (ctype_digit($transaction)) {
                    $q->orWhere('id', (int) $transaction);
                }
            })
            ->firstOrFail();

        $order = $tx->order()->firstOrFail();
        $this->authorizeOrderAccess($request, $order);

        if ($tx->isPaid()) {
            return redirect()->route('payment.success', $order->order_number)
                ->with('status', 'This payment has already been verified and cannot be cancelled.');
        }

        PaymentTransaction::whereKey($tx->id)
            ->whereIn('status', ['pending', 'initiated'])
            ->update(['status' => 'cancelled', 'updated_at' => now()]);

        return redirect()->route('payment.show', $order->order_number)
            ->with('status', 'Payment attempt cancelled. You can start a fresh payment attempt below.');
    }

    private function redirectForOutcome(array $result, Request $request): RedirectResponse
    {
        $outcome = $result['outcome'] ?? 'not_found';
        $order = $result['order'] ?? null;

        if (! $order) {
            return redirect()->to(safe_route('home', absolute: false))
                ->with('error', 'We could not match this payment to an order. Please contact support with your payment reference.');
        }

        // Only the request that completes the payment may see the confirmation without logging in.
        // Replaying an old callback URL must not open somebody else's order.
        if ($outcome === 'paid') {
            $ids = session()->get('checkout_order_ids', []);
            if (! is_array($ids)) {
                $ids = [];
            }
            $ids[] = (int) $order->id;
            session()->put('checkout_order_ids', array_values(array_unique($ids)));
        }

        if (in_array($outcome, ['paid', 'already_paid'], true) || $order->isPaid()) {
            return redirect()->route('payment.success', $order->order_number)
                ->with('status', 'Payment verified successfully.');
        }

        if (in_array($outcome, ['late_payment_review', 'duplicate_payment_review', 'pending', 'refunded'], true)) {
            return redirect()->route('payment.pending', $order->order_number)
                ->with('status', $outcome === 'pending' ? 'Your payment is still being confirmed by the provider. You can check status below.' : 'Your payment requires a quick review by our team. Please do not pay again.');
        }

        $message = match ($outcome) {
            'invalid_signature' => 'Payment could not be verified securely. Your order remains unpaid - you can retry safely.',
            'cancelled' => 'Payment was cancelled. Your order remains reserved for a short time - you can retry.',
            'not_found' => 'Transaction reference not found.',
            default => 'Payment was not completed. You can try again or choose another payment method.',
        };

        return redirect()->route('payment.failure', $order->order_number)->with('error', $message);
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user) {
            if ($user->isAdmin() || ($order->user_id !== null && (int) $order->user_id === (int) $user->id)) {
                return;
            }
        }

        $sessionIds = array_map('intval', (array) $request->session()->get('checkout_order_ids', []));
        if (in_array((int) $order->id, $sessionIds, true)) {
            return;
        }

        abort(403, 'You are not authorized to view this payment.');
    }
}

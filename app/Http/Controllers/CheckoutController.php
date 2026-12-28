<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Address;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CartSummaryService;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private CartSummaryService $summary,
        private CheckoutService $checkout,
    ) {}

    public function index(Request $request, PaymentManager $payments): View|RedirectResponse
    {
        $items = $this->cart->items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('info', 'Your cart is empty. Add a product to check out.');
        }

        return view('checkout.index', [
            'items' => $items,
            'totals' => $this->summary->totals($items),
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get(),
            'provinces' => Address::PROVINCES,
            'gateways' => $payments->availableGateways(),
            'defaultGateway' => $payments->defaultGatewayCode(),
            'idempotencyKey' => $this->checkout->generateIdempotencyKey(),
        ]);
    }

    public function shippingOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'province' => ['required', Rule::in(Address::PROVINCES)],
            'district' => ['nullable', 'string', 'max:80'],
        ]);

        return response()->json(['options' => $this->summary->shippingOptions($data['province'], $data['district'] ?? null)]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $order = $this->checkout->placeOrder($request->user(), $request->validated(), $request->validated('idempotency_key'));

        return $order->payment_method === 'cod'
            ? redirect()->route('orders.confirmation', $order)
            : redirect()->route('payment.show', $order->order_number);
    }

    public function confirmation(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('checkout.confirmation', ['order' => $order->load(['items.product.images', 'paymentGateway'])]);
    }
}

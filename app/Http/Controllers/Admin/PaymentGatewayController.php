<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Services\GatewayConfigService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function __construct(
        private GatewayConfigService $configs,
        private PaymentManager $payments,
    ) {}

    public function index(): View
    {
        $gateways = PaymentGateway::ordered()->with('updatedBy')->get();

        $readiness = [];
        foreach ($gateways as $gateway) {
            $readiness[$gateway->id] = $this->payments->gateway($gateway->code)->validateConfig($gateway);
        }

        return view('admin.payment-gateways.index', compact('gateways', 'readiness'));
    }

    public function show(PaymentGateway $paymentGateway): View
    {
        $errors = $this->payments->gateway($paymentGateway->code)->validateConfig($paymentGateway);

        return view('admin.payment-gateways.show', [
            'gateway' => $paymentGateway->load('updatedBy'),
            'configErrors' => $errors,
        ]);
    }

    public function edit(PaymentGateway $paymentGateway): View
    {
        return view('admin.payment-gateways.edit', [
            'gateway' => $paymentGateway->load('updatedBy'),
            'configErrors' => $this->payments->gateway($paymentGateway->code)->validateConfig($paymentGateway),
        ]);
    }

    public function update(Request $request, PaymentGateway $paymentGateway): RedirectResponse
    {
        if (! $request->user()?->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_enabled' => ['nullable', 'boolean'],
            'is_sandbox' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'merchant_id' => ['nullable', 'string', 'max:191'],
            'public_key' => ['nullable', 'string', 'max:1000'],
            'secret_key' => ['nullable', 'string', 'max:1000'],
            'extra_config' => ['nullable', 'array'],
        ]);

        $data = array_merge($validated, [
            'is_enabled' => $request->boolean('is_enabled'),
            'is_sandbox' => $request->boolean('is_sandbox'),
            'is_default' => $request->boolean('is_default'),
            'display_order' => $validated['display_order'] ?? $paymentGateway->display_order,
        ]);

        $this->configs->update($paymentGateway, $data, $request->user());

        return redirect()->route('admin.payment-gateways.index')
            ->with('status', $paymentGateway->name.' configuration saved. Secrets are encrypted and never displayed.');
    }
}

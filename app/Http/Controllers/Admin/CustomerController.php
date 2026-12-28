<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.customers.index', [
            'customers' => User::customers()->withCount('orders')
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['name', 'email', 'phone'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.customers.form', ['customer' => (new User)->forceFill(['is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $customer = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $customer->forceFill(['role' => UserRole::Customer->value, 'is_active' => $request->boolean('is_active')])->save();
        log_activity('customer.created', $customer, 'Customer account created');

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer created.');
    }

    public function show(User $customer): View
    {
        abort_unless($customer->isCustomer(), 404);

        return view('admin.customers.show', [
            'customer' => $customer->load('addresses')->loadCount(['orders', 'reviews', 'returnRequests']),
            'orders' => $customer->orders()->latest()->paginate(10),
            'spent' => (int) $customer->orders()->where('payment_status', 'paid')->sum('total_amount'),
        ]);
    }

    public function edit(User $customer): View
    {
        abort_unless($customer->isCustomer(), 404);

        return view('admin.customers.form', compact('customer'));
    }

    public function update(UserRequest $request, User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->fill($request->safe()->only(['name', 'email', 'phone']));
        if ($customer->isDirty('email')) {
            $customer->email_verified_at = null;
        }
        if ($request->filled('password')) {
            $customer->password = $request->validated('password');
        }
        $customer->forceFill(['is_active' => $request->boolean('is_active')])->save();
        log_activity('customer.updated', $customer, 'Customer account updated', ['is_active' => $customer->is_active]);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }

    /**
     * Customers are deactivated rather than deleted, which keeps their orders and payments auditable.
     */
    public function destroy(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->forceFill(['is_active' => false])->save();
        log_activity('customer.deactivated', $customer, 'Customer account deactivated');

        return back()->with('success', 'Customer deactivated. They can no longer log in.');
    }
}

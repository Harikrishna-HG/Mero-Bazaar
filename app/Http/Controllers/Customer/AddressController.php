<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddressRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.addresses.index', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('customer.addresses.form', ['address' => new Address, 'provinces' => Address::PROVINCES]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $this->save($request->user(), new Address, $request);

        return redirect()->route('account.addresses.index')->with('success', 'Address saved.');
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('customer.addresses.form', ['address' => $address, 'provinces' => Address::PROVINCES]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);
        $this->save($request->user(), $address, $request);

        return redirect()->route('account.addresses.index')->with('success', 'Address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    private function save(User $user, Address $address, AddressRequest $request): void
    {
        DB::transaction(function () use ($user, $address, $request): void {
            $isDefault = $request->boolean('is_default') || $address->is_default || ! $user->addresses()->exists();
            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }
            $address->fill([...$request->validated(), 'is_default' => $isDefault]);
            $user->addresses()->save($address);
        });
    }
}

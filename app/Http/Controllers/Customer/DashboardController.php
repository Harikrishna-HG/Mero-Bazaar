<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Landing page after login: staff go to the admin panel, customers to their account.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('customer.dashboard', [
            'user' => $user,
            'orderCount' => $user->orders()->count(),
            'openOrderCount' => $user->orders()->whereNotIn('status', ['delivered', 'cancelled', 'returned'])->count(),
            'wishlistCount' => $user->wishlistItems()->count(),
            'reviewCount' => $user->reviews()->count(),
            'recentOrders' => $user->orders()->withCount('items')->latest()->limit(5)->get(),
            'address' => $user->defaultAddress(),
        ]);
    }
}

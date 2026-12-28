<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'password' => 'Administrator accounts cannot be self-deleted. Contact a super administrator.',
            ]);
        }

        $hasOpenOrders = $user->orders()
            ->whereNotIn('status', ['delivered', 'cancelled', 'returned'])
            ->exists();

        if ($hasOpenOrders) {
            throw ValidationException::withMessages([
                'password' => 'You have open orders. Please complete or cancel them before deleting your account.',
            ]);
        }

        $productIds = $user->reviews()->pluck('product_id')->unique()->all();

        Auth::logout();

        $user->delete();

        foreach ($productIds as $productId) {
            Review::recalculateProductRating((int) $productId);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request): View
    {
        return view('customer.reviews.index', [
            'reviews' => $request->user()->reviews()->with('product.images')->latest()->paginate(10),
        ]);
    }

    public function store(ReviewRequest $request, Product $product): RedirectResponse
    {
        $this->reviews->submit($request->user(), $product, $request->validated());

        return back()->with('success', 'Thank you! Your review will appear after approval.');
    }

    public function edit(Review $review): View
    {
        Gate::authorize('update', $review);

        return view('customer.reviews.edit', ['review' => $review->load('product')]);
    }

    public function update(ReviewRequest $request, Review $review): RedirectResponse
    {
        Gate::authorize('update', $review);
        $this->reviews->revise($review, $request->validated());

        return redirect()->route('account.reviews.index')->with('success', 'Review updated and sent for approval.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);
        $this->reviews->delete($review);

        return back()->with('success', 'Review deleted.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request): View
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with(['user', 'product'])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('comment', 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$request->string('q').'%'))))
                ->when($request->input('status') === 'approved', fn ($q) => $q->where('is_approved', true))
                ->when($request->input('status') === 'pending', fn ($q) => $q->where('is_approved', false)->whereNull('approved_by'))
                ->when($request->input('status') === 'rejected', fn ($q) => $q->where('is_approved', false)->whereNotNull('approved_by'))
                ->when($request->filled('rating'), fn ($q) => $q->where('rating', $request->integer('rating')))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['approve' => ['required', 'boolean']]);
        $this->reviews->moderate($review, (bool) $data['approve'], $request->user());

        return back()->with('success', $data['approve'] ? 'Review published.' : 'Review rejected.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->reviews->delete($review);
        log_activity('review.deleted', null, 'Review deleted (#'.$review->id.')');

        return back()->with('success', 'Review deleted.');
    }
}

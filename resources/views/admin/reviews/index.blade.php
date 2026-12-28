<x-admin-layout title="Reviews">
    <x-admin.filters placeholder="Search product or comment" :statuses="['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected']">
        <div><label for="filter-rating" class="sr-only">Rating</label><select id="filter-rating" name="rating" class="!w-auto"><option value="">Any rating</option>@foreach ([5, 4, 3, 2, 1] as $rating)<option value="{{ $rating }}" @selected((int) request('rating') === $rating)>{{ $rating }} stars</option>@endforeach</select></div>
    </x-admin.filters>
    <div class="space-y-4">
        @forelse ($reviews as $review)
            <article class="card p-5 text-sm">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><a href="{{ route('admin.products.show', $review->product) }}" class="font-semibold hover:text-brand-700">{{ $review->product->name }}</a><p class="text-xs text-slate-500">{{ $review->user?->name }} · {{ $review->created_at->format('d M Y') }}{{ $review->is_verified_purchase ? ' · Verified purchase' : '' }}</p></div><x-status-badge :status="$review->is_approved ? 'approved' : ($review->approved_by ? 'rejected' : 'pending')" /></div>
                <div class="mt-2"><x-stars :rating="$review->rating" /></div>
                @if ($review->title)<p class="mt-1 font-semibold">{{ $review->title }}</p>@endif
                <p class="mt-1 max-w-prose text-slate-700">{{ $review->comment }}</p>
                <div class="mt-3 flex gap-2">
                    @unless ($review->is_approved)<form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')<input type="hidden" name="approve" value="1"><button class="btn-primary btn-sm">Approve</button></form>@endunless
                    @if ($review->is_approved || ! $review->approved_by)<form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')<input type="hidden" name="approve" value="0"><button class="btn-outline btn-sm">Reject</button></form>@endif
                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" x-data @submit="confirm('Delete this review permanently?') || $event.preventDefault()">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Delete</button></form>
                </div>
            </article>
        @empty<x-empty-state title="No reviews found" />@endforelse
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
</x-admin-layout>

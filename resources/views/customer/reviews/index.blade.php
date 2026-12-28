<x-account-layout title="My reviews">
    <h1 class="text-xl font-extrabold">My reviews</h1>
    <div class="mt-5 space-y-4">
        @forelse ($reviews as $review)
            <article class="card flex gap-4 p-5 text-sm">
                <img src="{{ $review->product->imageUrl() }}" alt="" width="64" height="64" class="h-16 w-16 rounded-lg object-cover">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2"><a href="{{ $review->product->url() }}" class="font-semibold hover:text-brand-700">{{ $review->product->name }}</a><x-status-badge :status="$review->is_approved ? 'approved' : ($review->approved_by ? 'rejected' : 'pending')" /></div>
                    <x-stars :rating="$review->rating" /><p class="mt-1 text-slate-700">{{ $review->comment }}</p>
                    <div class="mt-3 flex gap-2"><a href="{{ route('account.reviews.edit', $review) }}" class="btn-outline btn-sm">Edit</a><form method="POST" action="{{ route('account.reviews.destroy', $review) }}" x-data @submit="confirm('Delete this review?') || $event.preventDefault()">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Delete</button></form></div>
                </div>
            </article>
        @empty
            <x-empty-state title="No reviews yet" description="After a delivery you can review the product on its page." />
        @endforelse
    </div>
    <div class="mt-6">{{ $reviews->links() }}</div>
</x-account-layout>

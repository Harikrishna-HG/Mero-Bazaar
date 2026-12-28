<x-account-layout title="Edit review">
    <h1 class="text-xl font-extrabold">Edit your review of {{ $review->product->name }}</h1>
    <form method="POST" action="{{ route('account.reviews.update', $review) }}" class="card mt-5 space-y-4 p-5">
        @csrf @method('PUT')
        <x-form.select name="rating" label="Rating" :options="[5 => '5 – Excellent', 4 => '4 – Good', 3 => '3 – Average', 2 => '2 – Poor', 1 => '1 – Very poor']" :value="$review->rating" required />
        <x-form.input name="title" label="Title (optional)" :value="$review->title" maxlength="120" />
        <x-form.textarea name="comment" label="Your review" :value="$review->comment" required maxlength="2000" />
        <p class="text-xs text-slate-500">Edited reviews are checked again before they appear.</p>
        <button class="btn-primary">Save review</button>
    </form>
</x-account-layout>

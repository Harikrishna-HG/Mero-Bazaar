<x-store-layout title="Blog" meta-description="Shopping guides, deals and product advice for Nepal.">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="['Blog' => null]" /><h1 class="mt-4 text-3xl font-extrabold tracking-tight">Blog</h1>
        <form method="GET" class="mt-5 flex flex-wrap gap-3" role="search"><label for="blog-q" class="sr-only">Search articles</label><input id="blog-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search articles" class="!w-64 max-w-full"><label for="blog-category" class="sr-only">Category</label><select id="blog-category" name="category" class="!w-auto"><option value="">All topics</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>@endforeach</select><button class="btn-primary">Search</button></form>
        <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($posts as $post)<x-blog-card :post="$post" />@empty<x-empty-state title="No articles found" class="col-span-full" />@endforelse
        </div>
        <div class="mt-8">{{ $posts->links() }}</div>
    </div>
</x-store-layout>

<x-admin-layout title="Blog posts">
    <x-admin.filters placeholder="Search posts" :statuses="['draft' => 'Draft', 'published' => 'Published']" :create="route('admin.blog-posts.create')" create-label="Write post" />
    <x-admin.table :headers="['Title', 'Category', 'Author', 'Published', 'Status', 'Actions']" :rows="$posts" empty="No posts found">
        @foreach ($posts as $post)<tr class="hover:bg-slate-50"><td class="table-td max-w-sm truncate font-semibold">{{ $post->title }}</td><td class="table-td">{{ $post->category?->name }}</td><td class="table-td">{{ $post->author?->name }}</td><td class="table-td">{{ $post->published_at?->format('d M Y') ?? '–' }}</td><td class="table-td"><x-status-badge :status="$post->status" /></td><x-admin.actions :name="$post->title" :view="$post->status === 'published' && $post->published_at?->isPast() ? $post->url() : null" :edit="route('admin.blog-posts.edit', $post)" :delete="route('admin.blog-posts.destroy', $post)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>

<x-admin-layout title="Pages">
    <x-admin.filters placeholder="Search pages" :statuses="['published' => 'Published', 'draft' => 'Hidden']" :create="route('admin.pages.create')" create-label="Add page" />
    <x-admin.table :headers="['Title', 'Address', 'Updated', 'Status', 'Actions']" :rows="$pages" empty="No pages found">
        @foreach ($pages as $page)<tr class="hover:bg-slate-50"><td class="table-td font-semibold">{{ $page->title }}</td><td class="table-td">/{{ $page->slug }}</td><td class="table-td">{{ $page->updated_at->format('d M Y') }}</td><td class="table-td"><x-status-badge :status="$page->is_published ? 'published' : 'draft'" :label="$page->is_published ? 'Published' : 'Hidden'" /></td><x-admin.actions :name="$page->title" :view="$page->is_published ? $page->url() : null" :edit="route('admin.pages.edit', $page)" :delete="in_array($page->slug, App\Http\Controllers\Admin\PageController::SYSTEM_SLUGS, true) ? null : route('admin.pages.destroy', $page)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>

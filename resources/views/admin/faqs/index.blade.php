<x-admin-layout title="FAQs">
    <x-admin.filters placeholder="Search questions" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.faqs.create')" create-label="Add question" />
    <x-admin.table :headers="['Question', 'Group', 'Order', 'Status', 'Actions']" :rows="$faqs" empty="No questions found">
        @foreach ($faqs as $faq)<tr class="hover:bg-slate-50"><td class="table-td !whitespace-normal font-medium">{{ $faq->question }}</td><td class="table-td">{{ $faq->category }}</td><td class="table-td">{{ $faq->sort_order }}</td><td class="table-td"><x-status-badge :status="$faq->is_active ? 'active' : 'inactive'" /></td><x-admin.actions name="question" :edit="route('admin.faqs.edit', $faq)" :delete="route('admin.faqs.destroy', $faq)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>

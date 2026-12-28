<x-admin-layout :title="$faq->exists ? 'Edit question' : 'Add question'">
    <x-admin.form :action="$faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store')" :method="$faq->exists ? 'PUT' : 'POST'" :cancel="route('admin.faqs.index')">
        <x-admin.panel>
            <x-form.input name="question" label="Question" :value="$faq->question" required maxlength="255" />
            <x-form.textarea name="answer" label="Answer" :value="$faq->answer" required rows="6" />
            <x-form.input name="category" label="Group" :value="$faq->category" maxlength="60" list="faq-groups" /><datalist id="faq-groups">@foreach ($groups as $group)<option value="{{ $group }}">@endforeach</datalist>
            <x-form.input name="sort_order" label="Display order" type="number" min="0" :value="$faq->sort_order" required />
            <x-form.checkbox name="is_active" label="Active" :checked="$faq->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>

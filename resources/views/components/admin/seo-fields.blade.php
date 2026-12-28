@props(['model'])

<x-admin.panel title="Search engines">
    <x-form.input name="meta_title" label="Page title for search results" :value="$model->meta_title" maxlength="190" help="Leave empty to use the name." />
    <x-form.input name="meta_description" label="Description for search results" :value="$model->meta_description" maxlength="255" />
</x-admin.panel>

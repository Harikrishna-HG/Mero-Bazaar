<x-admin-layout :title="$blogPost->exists ? 'Edit post' : 'Write post'">
    <x-admin.form :action="$blogPost->exists ? route('admin.blog-posts.update', $blogPost) : route('admin.blog-posts.store')" :method="$blogPost->exists ? 'PUT' : 'POST'" :cancel="route('admin.blog-posts.index')">
        <x-admin.panel columns>
            <x-form.input name="title" label="Title" :value="$blogPost->title" required maxlength="190" />
            <x-form.input name="slug" label="Web address (slug)" :value="$blogPost->slug" maxlength="200" help="Leave empty to create it from the title." />
            <x-form.select name="blog_category_id" label="Category" :options="$categories" :value="$blogPost->blog_category_id" placeholder="No category" />
            <x-form.input name="tags" label="Tags" :value="implode(', ', $blogPost->tags ?? [])" maxlength="255" help="Separate with commas." />
            <div class="sm:col-span-2"><x-form.input name="excerpt" label="Summary" :value="$blogPost->excerpt" maxlength="255" /></div>
            <div class="sm:col-span-2"><x-form.textarea name="content" label="Content" :value="$blogPost->content" required rows="16" help="Basic HTML is allowed. Scripts are removed." /></div>
            <x-form.image name="featured_image" label="Image" :current="$blogPost->featured_image ? $blogPost->imageUrl() : null" />
            <div class="space-y-4"><x-form.select name="status" label="Status" :options="['draft' => 'Draft', 'published' => 'Published']" :value="$blogPost->status" required /><x-form.input name="published_at" label="Publish on" type="datetime-local" :value="$blogPost->published_at?->format('Y-m-d\TH:i')" help="Empty means now. A future date schedules the post." /><x-form.checkbox name="is_featured" label="Featured" :checked="$blogPost->is_featured" /></div>
        </x-admin.panel>
        <x-admin.seo-fields :model="$blogPost" />
    </x-admin.form>
</x-admin-layout>

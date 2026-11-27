@php $editing = isset($post); @endphp

<div class="grid grid-sidebar" style="align-items:start">
    <div class="panel">
        <div class="panel-body stack">
            <x-field name="title" :label="__('admin.post_title')" :value="$editing ? $post->title : null" required id="postTitle" />
            <x-field name="slug" :label="__('admin.post_slug')" :value="$editing ? $post->slug : null" :hint="__('admin.post_slug_hint')" />
            <x-field name="excerpt" type="textarea" :label="__('admin.excerpt')" :value="$editing ? $post->excerpt : null"
                     rows="3" maxlength="500" id="postExcerpt" :hint="__('admin.excerpt_hint')" />
            <p class="hint" data-counter-for="postExcerpt" style="text-align:end"></p>

            <x-field name="body" type="textarea" :label="__('admin.body')" :value="$editing ? $post->body : null"
                     rows="20" required :hint="__('admin.body_hint')" />
        </div>
    </div>

    <aside class="stack">
        <div class="panel panel-pad stack">
            <x-field name="status" :label="__('common.status')" required :value="$editing ? $post->status : 'draft'"
                     :options="['draft' => __('status.draft'), 'scheduled' => __('status.scheduled'), 'published' => __('status.published'), 'archived' => __('status.archived')]" />

            <x-field name="published_at" type="datetime-local" :label="__('admin.publish_at')"
                     :value="$editing ? $post->published_at?->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')"
                     :hint="__('admin.publish_at_hint')" />

            <x-field name="category_id" :label="__('admin.category')" :value="$editing ? $post->category_id : null"
                     :options="$categories->pluck('name', 'id')->all()" :placeholder="__('auth.select')" />

            <div class="field">
                <label class="label" for="postTags">{{ __('admin.tags') }}</label>
                <select id="postTags" class="select" name="tags[]" multiple size="6">
                    @foreach ($tags as $tag)
                        <option value="{{ $tag->id }}" @selected($editing && $post->tags->contains($tag->id))>{{ $tag->name }}</option>
                    @endforeach
                </select>
                <p class="hint">{{ __('admin.tags_hint') }}</p>
            </div>

            <label class="check">
                <input type="checkbox" name="is_featured" value="1" @checked($editing && $post->is_featured)>
                <span>{{ __('admin.feature_post') }}</span>
            </label>
        </div>

        <div class="panel panel-pad stack-s">
            <h3 class="t-4">{{ __('admin.cover_image') }}</h3>
            <img id="coverPreview" src="{{ $editing ? $post->cover_url : asset('assets/img/editorial/default-cover.svg') }}"
                 alt="" class="ratio-16-9" style="width:100%;object-fit:cover;border:1px solid var(--rule);border-radius:var(--radius)">
            <input type="file" name="cover" accept="image/*" class="input" data-preview="coverPreview">
        </div>

        <div class="panel panel-pad stack">
            <h3 class="t-4">{{ __('admin.seo') }}</h3>
            <x-field name="meta_title" :label="__('admin.meta_title')" :value="$editing ? $post->meta_title : null" maxlength="200" />
            <x-field name="meta_description" type="textarea" :label="__('admin.meta_description')"
                     :value="$editing ? $post->meta_description : null" rows="3" maxlength="300" />
        </div>
    </aside>
</div>

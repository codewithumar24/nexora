@extends('layouts.app')
@section('title', __('nav.testimonials'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.testimonials_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="testimonialModal">{{ __('admin.new_testimonial') }}</button>@endpermission
@endsection

@section('content')
<div class="grid grid-3">
    @forelse ($testimonials as $testimonial)
        <article class="panel panel-pad stack-s">
            <div class="row-tight spread">
                <div class="row-tight">
                    <span class="avatar avatar-sm avatar-initials">{{ initials_of($testimonial->author_name) }}</span>
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $testimonial->author_name }}</div>
                        <div class="t-micro faint">{{ $testimonial->author_title }}, {{ $testimonial->company }}</div>
                    </div>
                </div>
                <span class="t-micro num">{{ str_repeat('★', $testimonial->rating) }}</span>
            </div>

            <p class="t-small muted">"{{ $testimonial->quote }}"</p>

            <div class="spread">
                <div class="row-tight">
                    @if ($testimonial->is_featured)<span class="badge badge-brand">{{ __('admin.featured') }}</span>@endif
                    <x-status :status="$testimonial->is_published ? 'published' : 'draft'" />
                </div>
                @permission('content.manage')
                    <form method="POST" action="{{ route('admin.content.testimonials.destroy', $testimonial) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.testimonial_delete_confirm') }}">{{ __('common.delete') }}</button>
                    </form>
                @endpermission
            </div>
        </article>
    @empty
        <x-empty :title="__('admin.no_testimonials')" />
    @endforelse
</div>

<div class="overlay" id="testimonialModal" role="dialog" aria-modal="true" aria-labelledby="testimonialTitle">
    <form method="POST" action="{{ route('admin.content.testimonials.store') }}" enctype="multipart/form-data" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="testimonialTitle">{{ __('admin.new_testimonial') }}</h2></div>
        <div class="modal-body stack">
            <div class="grid grid-2" style="gap:12px">
                <x-field name="author_name" :label="__('admin.author_name')" required id="tAuthor" />
                <x-field name="author_title" :label="__('admin.author_title')" required id="tTitle" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="company" :label="__('auth.company')" required id="tCompany" />
                <x-field name="rating" type="number" :label="__('admin.rating')" required id="tRating" value="5" min="1" max="5" />
            </div>
            <x-field name="quote" type="textarea" :label="__('admin.quote')" required rows="4" maxlength="600" id="tQuote" />
            <input type="file" name="avatar" accept="image/*" class="input">
            <div class="row-tight">
                <label class="check"><input type="checkbox" name="is_published" value="1" checked><span class="t-small">{{ __('status.published') }}</span></label>
                <label class="check"><input type="checkbox" name="is_featured" value="1"><span class="t-small">{{ __('admin.featured') }}</span></label>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
        </div>
    </form>
</div>
@endsection

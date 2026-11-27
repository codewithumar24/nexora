@extends('layouts.app')
@section('title', __('nav.languages'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.languages_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.languages_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.available_languages') }}</h2></header>
        <div class="panel-body stack-s">
            @foreach ($languages as $language)
                <form method="POST" action="{{ route('admin.system.languages.update', $language) }}"
                      class="spread" style="padding-block:10px;border-bottom:1px solid var(--rule)">
                    @csrf @method('PUT')
                    <div class="row-tight" style="flex:1">
                        <span class="badge">{{ strtoupper($language->code) }}</span>
                        <div>
                            <div class="t-small" style="font-weight:600">{{ $language->name }}</div>
                            <input class="input t-micro" name="native_name" value="{{ $language->native_name }}"
                                   style="padding:4px 8px;width:160px;margin-top:4px" aria-label="{{ __('admin.native_name') }}">
                        </div>
                    </div>

                    <div class="row-tight">
                        <select class="select t-small" name="direction" style="width:auto;padding-block:6px">
                            <option value="ltr" @selected($language->direction === 'ltr')>LTR</option>
                            <option value="rtl" @selected($language->direction === 'rtl')>RTL</option>
                        </select>
                        <label class="check"><input type="checkbox" name="is_active" value="1" @checked($language->is_active)><span class="t-micro">{{ __('status.active') }}</span></label>
                        <button class="btn btn-outline btn-sm">{{ __('common.save') }}</button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    <aside class="stack">
        <form method="POST" action="{{ route('admin.system.translations.store') }}" class="panel">
            @csrf
            <div class="panel-head"><h2 class="t-4">{{ __('admin.override_string') }}</h2></div>
            <div class="panel-body stack-s">
                <p class="hint">{{ __('admin.override_hint') }}</p>
                <x-field name="locale" :label="__('common.language')" required id="trLocale"
                         :options="$languages->pluck('native_name', 'code')->all()" />
                <x-field name="group" :label="__('admin.string_group')" required id="trGroup" :placeholder="'marketing'" />
                <x-field name="key" :label="__('admin.string_key')" required id="trKey" :placeholder="'hero_headline'" />
                <x-field name="value" type="textarea" :label="__('admin.translated_text')" required rows="3" id="trValue" />
                <button class="btn btn-primary btn-sm">{{ __('common.save') }}</button>
            </div>
        </form>
    </aside>
</div>

<section class="panel" style="margin-top:24px">
    <header class="panel-head"><h2 class="t-4">{{ __('admin.overrides') }}</h2></header>
    <div class="table-wrap">
        <table class="table table-compact">
            <thead><tr><th>{{ __('common.language') }}</th><th>{{ __('admin.string_group') }}</th><th>{{ __('admin.string_key') }}</th><th>{{ __('admin.translated_text') }}</th></tr></thead>
            <tbody>
                @forelse ($translations as $translation)
                    <tr>
                        <td class="t-micro">{{ strtoupper($translation->locale) }}</td>
                        <td class="t-micro">{{ $translation->group }}</td>
                        <td><code class="t-micro">{{ $translation->key }}</code></td>
                        <td class="t-micro">{{ Str::limit($translation->value, 80) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty :title="__('admin.no_overrides')" :body="__('admin.no_overrides_body')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($translations->hasPages())<div class="panel-foot">{{ $translations->links('partials.pagination') }}</div>@endif
</section>
@endsection

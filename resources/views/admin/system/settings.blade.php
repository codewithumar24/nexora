@extends('layouts.app')
@section('title', __('nav.settings'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.settings_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.settings_subheadline') }}</p>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.system.settings.update') }}" enctype="multipart/form-data" data-pending>
    @csrf @method('PUT')

    <div class="stack">
        @foreach ($groups as $group => $settings)
            <section class="panel">
                <header class="panel-head"><h2 class="t-4">{{ __('admin.settings_group_'.$group, [], null) ?: ucfirst($group) }}</h2></header>
                <div class="panel-body grid grid-2" style="gap:20px">
                    @foreach ($settings as $setting)
                        <div class="field">
                            <label class="label" for="setting-{{ $setting->key }}">{{ $setting->label }}</label>

                            @switch($setting->type)
                                @case('boolean')
                                    <label class="check">
                                        <input id="setting-{{ $setting->key }}" type="checkbox" name="settings[{{ $setting->key }}]" value="1" @checked($setting->value)>
                                        <span class="t-small">{{ $setting->description }}</span>
                                    </label>
                                    @break

                                @case('text')
                                    <textarea id="setting-{{ $setting->key }}" class="textarea" name="settings[{{ $setting->key }}]" rows="3">{{ $setting->value }}</textarea>
                                    @break

                                @case('file')
                                    <div class="row-tight">
                                        @if ($setting->value)<img src="{{ asset('storage/'.$setting->value) }}" alt="" style="height:40px">@endif
                                        <input id="setting-{{ $setting->key }}" type="file" class="input" name="files[{{ $setting->key }}]" accept="image/*">
                                        <input type="hidden" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}">
                                    </div>
                                    @break

                                @case('select')
                                    <select id="setting-{{ $setting->key }}" class="select" name="settings[{{ $setting->key }}]">
                                        @foreach (($setting->options ?? []) as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}" @selected((string) $setting->value === (string) $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                    @break

                                @default
                                    <input id="setting-{{ $setting->key }}" class="input"
                                           type="{{ $setting->type === 'number' ? 'number' : 'text' }}"
                                           name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"
                                           @if ($setting->type === 'number') step="any" @endif>
                            @endswitch

                            @if ($setting->description && $setting->type !== 'boolean')
                                <p class="hint">{{ $setting->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <button class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
    </div>
</form>
@endsection

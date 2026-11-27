@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'options' => null,
    'rows' => null,
    'icon' => null,       // mail | lock | user | building | phone | briefcase
    'strength' => false,  // show a live strength meter under a password
])

@php
    $id = $attributes->get('id', $name);
    $icons = [
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/>',
        'lock'      => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 118 0v3"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'building'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/>',
        'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2M3 12h18"/>',
    ];
    $hasIcon = $icon && isset($icons[$icon]);
    $isPassword = $type === 'password';
@endphp

<div class="field">
    <label class="label" for="{{ $id }}">
        {{ $label }}
        @if ($required)<span aria-hidden="true" style="color:var(--signal)">*</span>@endif
    </label>

    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" class="select" @required($required)
                {{ $attributes->except(['id', 'class']) }}
                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}">
            @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" class="textarea" rows="{{ $rows ?? 5 }}"
                  placeholder="{{ $placeholder }}" @required($required)
                  {{ $attributes->except(['id', 'class']) }}
                  aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}">{{ old($name, $value) }}</textarea>
    @else
        <div class="input-wrap {{ $hasIcon ? 'has-icon' : '' }}">
            @if ($hasIcon)
                <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
            @endif

            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" class="input"
                   value="{{ $isPassword ? '' : old($name, $value) }}"
                   placeholder="{{ $placeholder }}" @required($required)
                   {{ $attributes->except(['id', 'class']) }}
                   aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                   @if ($hint || $errors->has($name)) aria-describedby="{{ $id }}-note" @endif
                   @if (! $isPassword && ! $hasIcon) style="padding-inline-end:15px" @endif>

            @if ($isPassword)
                <button type="button" class="pw-toggle" aria-pressed="false" aria-controls="{{ $id }}"
                        aria-label="{{ __('auth.show_password') }}"
                        data-show="{{ __('auth.show_password') }}" data-hide="{{ __('auth.hide_password') }}">
                    <svg class="eye-on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4.2M6.6 6.6A17 17 0 002 12s3.6 7 10 7a9.7 9.7 0 005.4-1.6M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                </button>
            @endif
        </div>

        @if ($isPassword && $strength)
            <div class="strength" data-strength-for="{{ $id }}" data-labels="{{ __('auth.strength_labels') }}" data-score="0"><i></i><i></i><i></i><i></i></div>
            <p class="strength-label" aria-live="polite"></p>
        @endif
    @endif

    @error($name)
        <p class="error-text" id="{{ $id }}-note">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>
            {{ $message }}
        </p>
    @else
        @if ($hint)<p class="hint" id="{{ $id }}-note">{{ $hint }}</p>@endif
    @enderror
</div>

@extends('layouts.app')
@section('title', __('nav.feature_flags'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.flags_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.flags_subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="flagModal">{{ __('admin.new_flag') }}</button>
@endsection

@section('content')
<div class="stack">
    @forelse ($flags as $flag)
        <form method="POST" action="{{ route('admin.system.flags.update', $flag) }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head">
                <div>
                    <h2 class="t-4">{{ $flag->name }}</h2>
                    <code class="t-micro faint">{{ $flag->key }}</code>
                </div>
                <div class="row-tight">
                    <span class="t-micro faint">{{ $flag->environment === 'all' ? __('admin.all_environments') : $flag->environment }}</span>
                    <button type="button" class="switch" role="switch" aria-checked="{{ $flag->is_enabled ? 'true' : 'false' }}"
                            data-toggle-url="{{ route('admin.system.flags.toggle', $flag) }}" data-label="{{ $flag->name }}"
                            aria-label="{{ __('admin.toggle_flag', ['name' => $flag->name]) }}"></button>
                </div>
            </div>

            <div class="panel-body grid grid-2" style="gap:16px">
                <x-field name="name" :label="__('admin.flag_name')" :value="$flag->name" required :id="'fn'.$flag->id" />
                <x-field name="description" :label="__('common.description')" :value="$flag->description" :id="'fd'.$flag->id" />

                <div class="field">
                    <label class="label" for="rollout{{ $flag->id }}">
                        {{ __('admin.rollout') }} — <span class="num">{{ $flag->rollout_percentage }}%</span>
                    </label>
                    <input id="rollout{{ $flag->id }}" type="range" name="rollout_percentage" min="0" max="100"
                           value="{{ $flag->rollout_percentage }}" style="width:100%"
                           oninput="this.previousElementSibling.querySelector('span').textContent = this.value + '%'">
                    <p class="hint">{{ __('admin.rollout_hint') }}</p>
                </div>

                <x-field name="environment" :label="__('admin.environment')" :value="$flag->environment" required :id="'fe'.$flag->id"
                         :options="['all' => __('admin.all_environments'), 'local' => 'local', 'staging' => 'staging', 'production' => 'production']" />

                <div class="field">
                    <span class="label">{{ __('admin.limit_to_roles') }}</span>
                    <div class="row-tight">
                        @foreach ($roles as $role)
                            <label class="check">
                                <input type="checkbox" name="enabled_for_roles[]" value="{{ $role->slug }}"
                                       @checked(in_array($role->slug, $flag->enabled_for_roles ?? [], true))>
                                <span class="t-micro">{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <span class="label">{{ __('admin.limit_to_plans') }}</span>
                    <div class="row-tight">
                        @foreach ($plans as $plan)
                            <label class="check">
                                <input type="checkbox" name="enabled_for_plans[]" value="{{ $plan->slug }}"
                                       @checked(in_array($plan->slug, $flag->enabled_for_plans ?? [], true))>
                                <span class="t-micro">{{ $plan->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button class="btn btn-primary btn-sm">{{ __('common.save_changes') }}</button>
            </div>
        </form>
    @empty
        <x-empty :title="__('admin.no_flags_title')" :body="__('admin.no_flags_body')" />
    @endforelse
</div>

<div class="overlay" id="flagModal" role="dialog" aria-modal="true" aria-labelledby="flagTitle">
    <form method="POST" action="{{ route('admin.system.flags.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="flagTitle">{{ __('admin.new_flag') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('admin.flag_name')" required id="newFlagName" />
            <x-field name="key" :label="__('admin.flag_key')" required id="newFlagKey" :placeholder="'forecast_v2'" :hint="__('admin.flag_key_hint')" />
            <x-field name="description" :label="__('common.description')" id="newFlagDescription" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="rollout_percentage" type="number" :label="__('admin.rollout')" value="0" required min="0" max="100" id="newFlagRollout" />
                <x-field name="environment" :label="__('admin.environment')" required id="newFlagEnv"
                         :options="['all' => __('admin.all_environments'), 'local' => 'local', 'staging' => 'staging', 'production' => 'production']" />
            </div>
            <label class="check"><input type="checkbox" name="is_enabled" value="1"><span>{{ __('admin.enable_now') }}</span></label>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection

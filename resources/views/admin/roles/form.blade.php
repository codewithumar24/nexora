@php $editing = isset($role); @endphp

<div class="grid grid-sidebar" style="align-items:start">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="t-4">{{ __('admin.permissions_for_role') }}</h2>
                <p class="t-micro muted" style="margin:2px 0 0">{{ __('admin.permissions_hint') }}</p>
            </div>
        </div>

        <div class="panel-body stack">
            @foreach ($permissions as $group => $items)
                <fieldset style="border:0;padding:0;margin:0">
                    <legend class="t-4" style="margin-bottom:10px">{{ $group }}</legend>
                    <div class="grid grid-2" style="gap:8px">
                        @foreach ($items as $permission)
                            <label class="check" style="padding:9px 11px;border:1px solid var(--rule);border-radius:var(--radius);
                                   {{ $permission->is_dangerous ? 'border-color:var(--signal)' : '' }}">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                       @checked($editing && $role->permissions->contains($permission->id))>
                                <span>
                                    <span class="t-small" style="font-weight:600">
                                        {{ $permission->name }}
                                        @if ($permission->is_dangerous)<span class="badge badge-signal">{{ __('admin.destructive') }}</span>@endif
                                    </span><br>
                                    <code class="t-micro faint">{{ $permission->slug }}</code>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </div>

    <aside class="panel">
        <div class="panel-head"><h2 class="t-4">{{ __('admin.role_details') }}</h2></div>
        <div class="panel-body stack">
            <x-field name="name" :label="__('admin.role_name')" :value="$editing ? $role->name : null" required />
            <x-field name="slug" :label="__('admin.role_slug')" :value="$editing ? $role->slug : null" required
                     :hint="__('admin.role_slug_hint')" :readonly="$editing && $role->is_system" />
            <x-field name="description" :label="__('common.description')" :value="$editing ? $role->description : null" />

            <x-field name="level" type="number" :label="__('admin.authority')" :value="$editing ? $role->level : 20" required
                     min="1" max="99" :hint="__('admin.authority_hint')" />

            <div class="field">
                <label class="label" for="color">{{ __('admin.role_colour') }}</label>
                <input id="color" class="input" type="color" name="color" value="{{ $editing ? $role->color : '#3346D3' }}" style="height:42px;padding:4px">
            </div>

            <label class="check">
                <input type="checkbox" name="is_default" value="1" @checked($editing && $role->is_default)>
                <span>
                    <span class="t-small">{{ __('admin.default_role') }}</span><br>
                    <span class="t-micro faint">{{ __('admin.default_role_hint') }}</span>
                </span>
            </label>
        </div>
    </aside>
</div>

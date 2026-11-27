<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('roles.manage');
    }

    public function rules(): array
    {
        $roleId = $this->route('role')?->id;

        return [
            'name'          => ['required', 'string', 'max:60'],
            'slug'          => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::unique('roles', 'slug')->ignore($roleId)],
            'description'   => ['nullable', 'string', 'max:255'],
            'level'         => ['required', 'integer', 'min:1', 'max:99'],
            'color'         => ['nullable', 'string', 'max:9'],
            'is_default'    => ['nullable', 'boolean'],
            'permissions'   => ['array'],
            'permissions.*' => ['exists:permissions,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && $this->filled('name')) {
            $this->merge(['slug' => \Illuminate\Support\Str::slug($this->input('name'))]);
        }
    }
}

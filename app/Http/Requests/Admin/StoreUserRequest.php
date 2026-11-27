<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.create');
    }

    public function rules(): array
    {
        return [
            'first_name'  => ['required', 'string', 'max:60'],
            'last_name'   => ['nullable', 'string', 'max:60'],
            'email'       => ['required', 'email', 'max:180', Rule::unique('users', 'email')],
            'phone'       => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')],
            'password'    => ['nullable', Password::min(10)->letters()->numbers()],
            'company'     => ['nullable', 'string', 'max:120'],
            'job_title'   => ['nullable', 'string', 'max:120'],
            'country_code'=> ['nullable', 'string', 'size:2'],
            'timezone'    => ['nullable', 'timezone'],
            'locale'      => ['nullable', Rule::in(array_keys(config('nexora.locales')))],
            'status'      => ['required', Rule::in(['pending', 'active', 'suspended', 'banned', 'archived'])],
            'roles'       => ['required', 'array', 'min:1'],
            'roles.*'     => ['exists:roles,id'],
            'avatar'      => ['nullable', 'image', 'max:'.config('nexora.uploads.avatar_max_kb')],
            'send_invite' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
        ];
    }
}

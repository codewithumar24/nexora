<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.update');
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id;

        return [
            'first_name'  => ['required', 'string', 'max:60'],
            'last_name'   => ['nullable', 'string', 'max:60'],
            'email'       => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($userId)],
            'phone'       => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($userId)],
            'password'    => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
            'company'     => ['nullable', 'string', 'max:120'],
            'job_title'   => ['nullable', 'string', 'max:120'],
            'country_code'=> ['nullable', 'string', 'size:2'],
            'city'        => ['nullable', 'string', 'max:120'],
            'timezone'    => ['nullable', 'timezone'],
            'locale'      => ['nullable', Rule::in(array_keys(config('nexora.locales')))],
            'currency'    => ['nullable', Rule::in(array_keys(config('nexora.currencies')))],
            'status'      => ['required', Rule::in(['pending', 'active', 'suspended', 'banned', 'archived'])],
            'suspension_reason' => ['nullable', 'required_if:status,suspended', 'string', 'max:255'],
            'roles'       => ['required', 'array', 'min:1'],
            'roles.*'     => ['exists:roles,id'],
            'avatar'      => ['nullable', 'image', 'max:'.config('nexora.uploads.avatar_max_kb')],
            'bio'         => ['nullable', 'string', 'max:1000'],
            'must_change_password' => ['nullable', 'boolean'],
        ];
    }
}

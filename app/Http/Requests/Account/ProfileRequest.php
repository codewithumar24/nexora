<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'   => ['required', 'string', 'max:60'],
            'last_name'    => ['nullable', 'string', 'max:60'],
            'email'        => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'job_title'    => ['nullable', 'string', 'max:120'],
            'company'      => ['nullable', 'string', 'max:120'],
            'city'         => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'timezone'     => ['required', 'timezone'],
            'locale'       => ['required', Rule::in(array_keys(config('nexora.locales')))],
            'currency'     => ['required', Rule::in(array_keys(config('nexora.currencies')))],
            'bio'          => ['nullable', 'string', 'max:600'],
            'avatar'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('nexora.uploads.avatar_max_kb')],
        ];
    }
}

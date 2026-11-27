<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
            'email'        => ['required', 'email:rfc,dns', 'max:180', Rule::unique('users', 'email')],
            'phone'        => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')],
            'password'     => ['required', 'confirmed', Password::min(10)->letters()->numbers()->symbols()],
            'company'      => ['nullable', 'string', 'max:120'],
            'job_title'    => ['nullable', 'string', 'max:120'],
            'industry'     => ['nullable', 'string', 'max:80'],
            'company_size' => ['nullable', Rule::in(['1-10', '11-50', '51-200', '201-1000', '1000+'])],
            'country_code' => ['nullable', 'string', 'size:2'],
            'timezone'     => ['nullable', 'timezone'],
            'locale'       => ['nullable', Rule::in(array_keys(config('nexora.locales')))],
            'currency'     => ['nullable', Rule::in(array_keys(config('nexora.currencies')))],
            'plan'         => ['nullable', 'exists:plans,slug'],
            'interval'     => ['nullable', Rule::in(['monthly', 'yearly'])],
            'marketing_opt_in' => ['nullable', 'boolean'],
            'terms'        => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'terms.accepted'  => __('validation.custom.terms.accepted'),
            'email.unique'    => __('auth.email_taken'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => $this->input('phone') ? preg_replace('/[^\d+]/', '', $this->input('phone')) : null,
        ]);
    }
}

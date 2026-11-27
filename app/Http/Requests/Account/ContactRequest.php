<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:180'],
            'phone'    => ['nullable', 'string', 'max:32'],
            'company'  => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'subject'  => ['required', 'string', 'max:180'],
            'interest' => ['nullable', Rule::in(['demo', 'pricing', 'partnership', 'support', 'press', 'other'])],
            'message'  => ['required', 'string', 'min:20', 'max:4000'],
            'website'  => ['nullable', 'max:0'], // honeypot: real people leave it empty
        ];
    }

    public function messages(): array
    {
        return [
            'message.min'    => __('validation.custom.message.min'),
            'website.max'    => __('validation.custom.honeypot'),
        ];
    }
}

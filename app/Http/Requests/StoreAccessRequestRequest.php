<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'message' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'string', 'max:0'],  // honeypot — must be empty
        ];
    }
    
    public function messages(): array
    {
        return [
            'name.required' => 'Please tell us your name.',
            'email.required' => 'We need your email to get back to you.',
            'email.email' => 'Please provide a valid email address.',
            'message.max' => 'Please keep the message under 500 characters.',
        ];
    }
}

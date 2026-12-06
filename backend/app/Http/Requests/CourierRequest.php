<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDispatcher() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->route('courier')),
            ],
            'password' => [
                $this->route('courier') ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'is_online' => ['nullable', 'boolean'],
            'last_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'last_longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Введите имя курьера.',
            'email.required' => 'Введите почту курьера.',
            'email.email' => 'Проверьте формат почты.',
            'email.unique' => 'Эта почта уже используется.',
            'password.required' => 'Придумайте пароль для курьера.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ];
    }
}

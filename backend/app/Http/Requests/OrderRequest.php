<?php

namespace App\Http\Requests;

use App\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'delivery_latitude' => ['required', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['required', 'numeric', 'between:-180,180'],
            'courier_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', UserRole::Courier->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Введите имя получателя.',
            'customer_phone.required' => 'Введите телефон получателя.',
            'delivery_address.required' => 'Введите адрес доставки.',
            'delivery_latitude.required' => 'Отметьте точку доставки на карте.',
            'delivery_longitude.required' => 'Отметьте точку доставки на карте.',
            'courier_id.exists' => 'Выбранный курьер не найден.',
        ];
    }
}

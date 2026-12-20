<?php

namespace App\Http\Requests\Api;

use App\OrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCourier() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                OrderStatus::Accepted->value,
                OrderStatus::InTransit->value,
                OrderStatus::Delivered->value,
            ])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Передайте новый статус заказа.',
            'status.in' => 'Этот статус нельзя установить из мобильного приложения.',
        ];
    }
}

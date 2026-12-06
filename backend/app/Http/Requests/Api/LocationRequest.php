<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LocationRequest extends FormRequest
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
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Передайте широту.',
            'latitude.numeric' => 'Широта должна быть числом.',
            'latitude.between' => 'Широта должна быть от -90 до 90.',
            'longitude.required' => 'Передайте долготу.',
            'longitude.numeric' => 'Долгота должна быть числом.',
            'longitude.between' => 'Долгота должна быть от -180 до 180.',
        ];
    }
}

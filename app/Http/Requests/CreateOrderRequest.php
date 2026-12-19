<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9+() -]{8,20}$/'],
            'delivery_method' => ['required', Rule::in(['pickup', 'delivery'])],
            'pickup_point' => [
                Rule::requiredIf($this->input('delivery_method') === 'pickup'),
                'nullable',
                'string',
                Rule::in(['Rumah Nathan', 'Kampus']),
            ],
            'home_address' => [
                Rule::requiredIf($this->input('delivery_method') === 'delivery'),
                'nullable',
                'string',
                'min:5',
                'max:150',
            ],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.topping_ids' => ['sometimes', 'array', 'max:10'],
            'items.*.topping_ids.*' => ['required', 'integer', 'distinct', 'exists:toppings,id'],
        ];
    }
}

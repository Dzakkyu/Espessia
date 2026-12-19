<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreToppingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'penjual';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'topping_name' => ['required', 'string', 'min:2', 'max:100'],
            'category' => ['required', Rule::in(['topping', 'sauce', 'side'])],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'color_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}

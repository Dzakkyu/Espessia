<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
            'flavor_name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'base_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000000'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'color_hex' => ['sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'type' => ['sometimes', 'required', Rule::in(['default', 'custom'])],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // sudah dilindungi middleware auth + admin
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'brand' => 'nullable|string',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'size' => 'nullable|array',
            'size.*' => 'nullable|string',
            'size_stocks' => 'nullable|array',
            'size_stocks.*' => 'nullable|integer|min:0',
            'size_stock_total' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0',
            'weight' => 'required|integer|min:0',
            'image1' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image2' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image3' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'delete_image1' => 'nullable|string|max:255',
            'delete_image2' => 'nullable|string|max:255',
            'delete_image3' => 'nullable|string|max:255',
        ];
    }
}

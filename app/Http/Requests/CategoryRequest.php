<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // sudah dilindungi middleware auth + admin
    }

    public function rules(): array
    {
        return [
            'category_name' => 'required|string|max:255',
            'size_type' => 'nullable|in:letter,number,none',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ];
    }
}

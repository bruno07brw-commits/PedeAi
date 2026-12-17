<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A autorização é realizada pelo middleware administrativo.
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=4096,max_height=4096',
            ],
            'is_available' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Selecione uma categoria.',
            'category_id.exists' => 'A categoria selecionada não existe.',
            'name.required' => 'Informe o nome do produto.',
            'name.max' => 'O nome deve ter até 120 caracteres.',
            'price.required' => 'Informe o preço do produto.',
            'price.numeric' => 'Informe um preço válido.',
            'price.min' => 'O preço deve ser maior que zero.',
            'image.image' => 'Selecione uma imagem válida.',
            'image.mimes' => 'Utilize JPG, PNG ou WebP.',
            'image.max' => 'A imagem deve ter até 4 MB.',
            'image.dimensions' => 'A imagem deve ter até 4096 x 4096 pixels.',
        ];
    }
}

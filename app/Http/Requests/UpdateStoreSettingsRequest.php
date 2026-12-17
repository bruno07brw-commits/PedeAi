<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // O acesso já é protegido pelo middleware de administrador
        return true;
    }

    protected function prepareForValidation(): void
    {
        $digits = fn ($value) => preg_replace('/\D+/', '', (string) $value);
        $money = fn ($value) => is_string($value) ? str_replace(',', '.', trim($value)) : $value;

        $phone = $digits($this->input('phone'));
        $whatsapp = $digits($this->input('whatsapp'));

        // WhatsApp sempre com o código do país (55)
        if ($whatsapp !== '' && strlen($whatsapp) <= 11) {
            $whatsapp = '55'.$whatsapp;
        }

        $this->merge([
            'phone' => $phone !== '' ? $phone : null,
            'whatsapp' => $whatsapp !== '' ? $whatsapp : null,
            'delivery_fee' => $money($this->input('delivery_fee')),
            'min_order' => $money($this->input('min_order')),
            'primary_color' => strtolower((string) $this->input('primary_color')),
            'secondary_color' => strtolower((string) $this->input('secondary_color')),
        ]);
    }

    public function rules(): array
    {
        $social = ['nullable', 'url', 'starts_with:https://', 'max:200'];

        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['required', 'regex:/^#[0-9a-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-f]{6}$/'],

            'address' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'digits_between:10,13'],
            'whatsapp' => ['nullable', 'digits_between:12,13'],
            'instagram_url' => $social,
            'facebook_url' => $social,
            'tiktok_url' => $social,

            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:200'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:1000'],
            'eta_min' => ['required', 'integer', 'min:5', 'max:240'],
            'eta_max' => ['required', 'integer', 'gte:eta_min', 'max:300'],
            'timezone' => ['required', 'timezone'],

            // Só imagens reais (SVG não é aceito), com limite de tamanho e de dimensões
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute.',
            'max' => 'O campo :attribute excede o limite permitido.',
            'regex' => 'Escolha uma cor válida para :attribute.',
            'url' => 'Informe o link completo de :attribute (começando com https://).',
            'starts_with' => 'O link de :attribute precisa começar com https://.',
            'image' => 'O arquivo de :attribute precisa ser uma imagem.',
            'mimes' => 'Use imagens JPG, PNG ou WebP em :attribute.',
            'logo.max' => 'O logotipo deve ter no máximo 2 MB.',
            'cover.max' => 'A capa deve ter no máximo 4 MB.',
            'dimensions' => 'A imagem de :attribute pode ter no máximo 3000 x 3000 pixels.',
            'eta_max.gte' => 'O tempo máximo deve ser maior ou igual ao tempo mínimo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'description' => 'descrição',
            'primary_color' => 'cor principal',
            'secondary_color' => 'cor secundária',
            'address' => 'endereço',
            'phone' => 'telefone',
            'whatsapp' => 'WhatsApp',
            'instagram_url' => 'Instagram',
            'facebook_url' => 'Facebook',
            'tiktok_url' => 'TikTok',
            'delivery_fee' => 'taxa de entrega',
            'min_order' => 'pedido mínimo',
            'eta_min' => 'tempo mínimo',
            'eta_max' => 'tempo máximo',
            'timezone' => 'fuso horário',
            'logo' => 'logotipo',
            'cover' => 'capa',
        ];
    }
}

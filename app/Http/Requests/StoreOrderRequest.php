<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Coupon;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Telefone: só dígitos, sem o prefixo 55
        $phone = preg_replace('/\D+/', '', (string) $this->input('customer_phone'));
        if (strlen($phone) > 11 && str_starts_with($phone, '55')) {
            $phone = substr($phone, 2);
        }

        // Troco: aceita "50", "50,00" ou "R$ 1.050,50"
        $changeFor = $this->input('change_for');
        if (is_string($changeFor)) {
            $changeFor = preg_replace('/[^\d,\.]/', '', $changeFor);
            if (str_contains($changeFor, ',')) {
                $changeFor = str_replace(',', '.', str_replace('.', '', $changeFor));
            }
            $changeFor = $changeFor === '' ? null : $changeFor;
        }

        $this->merge([
            'customer_phone' => $phone,
            'change_for' => $changeFor,
            'coupon_code' => Coupon::normalize((string) $this->input('coupon_code')) ?: null,
        ]);

        $card = $this->input('card');
        if (is_array($card)) {
            $card['number'] = preg_replace('/\D+/', '', (string) ($card['number'] ?? ''));
            $this->merge(['card' => $card]);
        }
    }

    public function rules(): array
    {
        $isCard = 'required_if:payment_method,credit_card,debit_card';

        return [
            'customer_name' => ['required', 'string', 'max:80'],
            'customer_phone' => ['required', 'digits_between:10,11'],
            'street' => ['required', 'string', 'max:120'],
            'number' => ['required', 'string', 'max:10'],
            'neighborhood' => ['required', 'string', 'max:80'],
            'complement' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:200'],

            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'needs_change' => ['nullable', 'boolean'],
            'change_for' => [
                Rule::requiredIf(fn () => $this->input('payment_method') === 'cash' && $this->boolean('needs_change')),
                'nullable', 'numeric', 'min:0.01', 'max:10000',
            ],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-]+$/'],

            'card.number' => [
                $isCard, 'nullable', 'digits_between:13,19',
                function ($attribute, $value, $fail) {
                    if (! $this->passesLuhn((string) $value)) {
                        $fail('Número de cartão inválido.');
                    }
                },
            ],
            'card.name' => [$isCard, 'nullable', 'string', 'max:60'],
            'card.expiry' => [
                $isCard, 'nullable', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/',
                function ($attribute, $value, $fail) {
                    [$month, $year] = array_map('intval', explode('/', (string) $value));

                    if (Carbon::createFromDate(2000 + $year, $month, 1)->endOfMonth()->isPast()) {
                        $fail('Cartão vencido.');
                    }
                },
            ],
            'card.cvv' => [$isCard, 'nullable', 'digits_between:3,4'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute.',
            'required_if' => 'Preencha o campo :attribute.',
            'max' => 'O campo :attribute excede o tamanho máximo permitido.',
            'digits_between' => 'O campo :attribute é inválido.',
            'customer_phone.digits_between' => 'Informe um telefone válido com DDD.',
            'payment_method.enum' => 'Escolha uma forma de pagamento válida.',
            'card.expiry.regex' => 'Informe a validade no formato MM/AA.',
            'items.required' => 'Seu carrinho está vazio.',
            'items.min' => 'Seu carrinho está vazio.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nome',
            'customer_phone' => 'telefone',
            'street' => 'rua',
            'number' => 'número',
            'neighborhood' => 'bairro',
            'complement' => 'complemento',
            'payment_method' => 'forma de pagamento',
            'change_for' => 'valor para o troco',
            'card.number' => 'número do cartão',
            'card.name' => 'nome no cartão',
            'card.expiry' => 'validade do cartão',
            'card.cvv' => 'código de segurança',
            'items' => 'itens',
        ];
    }

    /** Algoritmo de Luhn: detecta número de cartão digitado errado. */
    private function passesLuhn(string $number): bool
    {
        $sum = 0;
        $alternate = false;

        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];

            if ($alternate) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $alternate = ! $alternate;
        }

        return $sum > 0 && $sum % 10 === 0;
    }
}

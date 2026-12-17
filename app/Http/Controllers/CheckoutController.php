<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\CheckoutService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    /**
     * Calcula subtotal, desconto, taxa e total no servidor.
     */
    public function quote(Request $request, CheckoutService $checkout): JsonResponse
    {
        $phone = preg_replace('/\D+/', '', (string) $request->input('customer_phone'));
        if (strlen($phone) > 11 && str_starts_with($phone, '55')) {
            $phone = substr($phone, 2);
        }

        $request->merge([
            'customer_phone' => $phone !== '' ? $phone : null,
            'coupon_code' => Coupon::normalize((string) $request->input('coupon_code')) ?: null,
        ]);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'customer_phone' => ['nullable', 'digits_between:10,11'],
        ]);

        try {
            $quote = $checkout->quote($data['items'], $data['coupon_code'] ?? null, $data['customer_phone'] ?? null);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'subtotal' => $quote['subtotal'],
            'discount' => $quote['discount'],
            'delivery_fee' => $quote['delivery_fee'],
            'total' => $quote['total'],
            'coupon' => $quote['coupon']
                ? ['code' => $quote['coupon']->code, 'description' => $quote['coupon']->describe()]
                : null,
        ]);
    }
}

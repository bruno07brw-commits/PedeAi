<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\StoreSetting;
use DomainException;

class CheckoutService
{
    /**
     * Calcula tudo a partir do banco. O navegador só informa produto e quantidade.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @return array{lines: array, subtotal: float, discount: float, delivery_fee: float, total: float, coupon: ?Coupon}
     *
     * @throws DomainException
     */
    public function quote(array $items, ?string $couponCode = null, ?string $phone = null): array
    {
        $ids = collect($items)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->values();
        $products = Product::available()->whereIn('id', $ids)->get()->keyBy('id');

        if ($ids->isEmpty() || $products->count() !== $ids->count()) {
            throw new DomainException(
                'Alguns itens do carrinho não estão mais disponíveis. Atualize a página e tente novamente.'
            );
        }

        $lines = [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $product = $products[(int) $item['product_id']];
            $quantity = (int) $item['quantity'];
            $lineTotal = round((float) $product->price * $quantity, 2);

            $subtotal += $lineTotal;

            $lines[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'total' => $lineTotal,
            ];
        }

        $subtotal = round($subtotal, 2);

        $coupon = null;
        $discount = 0.0;

        if (filled($couponCode)) {
            $coupon = Coupon::findByCode($couponCode);

            if (! $coupon) {
                throw new DomainException('Cupom inválido.');
            }

            $coupon->assertUsable($subtotal, $phone);
            $discount = $coupon->discountFor($subtotal);
        }

        // A taxa de entrega é a configurada no painel da loja
        $deliveryFee = (float) StoreSetting::current()->delivery_fee;

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'delivery_fee' => $deliveryFee,
            'total' => round($subtotal - $discount + $deliveryFee, 2),
            'coupon' => $coupon,
        ];
    }
}

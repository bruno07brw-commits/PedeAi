<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StoreSetting;
use App\Payments\GatewayResult;
use App\Payments\PaymentGatewayFactory;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

class PlaceOrderService
{
    public function __construct(
        private CheckoutService $checkout,
        private StoreHours $hours,
    ) {}

    /**
     * @return array{order: Order, payment: Payment, duplicate: bool}
     *
     * @throws DomainException
     */
    public function place(array $data): array
    {
        $key = $data['idempotency_key'] ?? null;

        // Mesma tentativa repetida (clique duplo, internet que caiu): devolve o pedido já criado
        if ($key && ($existing = $this->findByKey($key))) {
            return $existing;
        }

        // Loja fechada: nenhum pedido novo, mesmo que o navegador tente
        $storeStatus = $this->hours->status();

        if (! $storeStatus['is_open']) {
            throw new DomainException($this->hours->closedText($storeStatus));
        }

        $method = PaymentMethod::from($data['payment_method']);
        $quote = $this->checkout->quote($data['items'], $data['coupon_code'] ?? null, $data['customer_phone']);

        // Pedido mínimo (sobre o subtotal, antes do cupom)
        $minOrder = (float) StoreSetting::current()->min_order;

        if ($quote['subtotal'] < $minOrder) {
            throw new DomainException(
                'O pedido mínimo é de R$ '.number_format($minOrder, 2, ',', '.').'. Adicione mais itens ao carrinho.'
            );
        }

        $changeFor = $this->changeFor($method, $data, $quote['total']);
        $gateway = PaymentGatewayFactory::make();

        $address = $data['street'].', '.$data['number'].' - '.$data['neighborhood'];
        if (! empty($data['complement'])) {
            $address .= ' ('.$data['complement'].')';
        }

        DB::beginTransaction();

        try {
            if ($quote['coupon']) {
                $quote['coupon']->claim();
            }

            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_address' => $address,
                'notes' => $data['notes'] ?? null,
                'payment_method' => $method->orderColumnValue(),
                'status' => OrderStatus::Pending,
                'subtotal' => $quote['subtotal'],
                'discount_amount' => $quote['discount'],
                'delivery_fee' => $quote['delivery_fee'],
                'total' => $quote['total'],
                'coupon_id' => $quote['coupon']?->id,
                'coupon_code' => $quote['coupon']?->code,
            ]);

            $order->items()->createMany($quote['lines']);

            $payment = Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount' => $quote['total'],
                'needs_change' => $changeFor !== null,
                'change_for' => $changeFor,
                'gateway' => $gateway->name(),
                'idempotency_key' => $key,
            ]);

            if ($method !== PaymentMethod::Cash) {
                $result = $gateway->charge($payment, $data['card'] ?? []);
                $this->applyResult($payment, $result);

                // Recusado: o pedido fica registrado como cancelado e o cupom é devolvido
                if ($payment->status === PaymentStatus::Declined) {
                    $order->transitionTo(OrderStatus::Cancelled, 'Pagamento recusado: '.$result->failureReason);
                }
            }

            DB::commit();
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();

            if ($key && ($existing = $this->findByKey($key))) {
                return $existing;
            }

            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        return [
            'order' => $order->fresh('items'),
            'payment' => $payment->fresh(),
            'duplicate' => false,
        ];
    }

    /** Corpo da resposta JSON enviado ao navegador. */
    public function responseBody(Order $order, Payment $payment): array
    {
        return [
            'success' => true,
            'message' => 'Pedido recebido com sucesso!',
            'order' => [
                'id' => $order->id,
                'tracking_url' => $order->tracking_url,
                'address' => $order->customer_address,
                'subtotal' => (float) $order->subtotal,
                'discount' => (float) $order->discount_amount,
                'coupon_code' => $order->coupon_code,
                'delivery_fee' => (float) $order->delivery_fee,
                'total' => (float) $order->total,
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'total' => (float) $item->total,
                ])->values()->all(),
                'payment' => [
                    'method' => $payment->method->value,
                    'method_label' => $payment->method->label(),
                    'status' => $payment->status->value,
                    'status_label' => $payment->status->label(),
                    'is_prepaid' => $payment->isPrepaid(),
                    'needs_change' => $payment->needs_change,
                    'change_for' => $payment->needs_change ? (float) $payment->change_for : null,
                    'card' => $payment->card_last4
                        ? trim(($payment->card_brand ?? 'Cartão').' final '.$payment->card_last4)
                        : null,
                ],
            ],
        ];
    }

    private function findByKey(string $key): ?array
    {
        $payment = Payment::query()->where('idempotency_key', $key)->with('order.items')->first();

        return $payment
            ? ['order' => $payment->order, 'payment' => $payment, 'duplicate' => true]
            : null;
    }

    private function changeFor(PaymentMethod $method, array $data, float $total): ?float
    {
        $needsChange = filter_var($data['needs_change'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($method !== PaymentMethod::Cash || ! $needsChange) {
            return null;
        }

        $changeFor = (float) ($data['change_for'] ?? 0);

        if ($changeFor <= $total) {
            throw new DomainException(
                'Para receber troco, informe um valor maior que o total do pedido (R$ '.number_format($total, 2, ',', '.').').'
            );
        }

        return round($changeFor, 2);
    }

    private function applyResult(Payment $payment, GatewayResult $result): void
    {
        $attributes = array_filter([
            'gateway_reference' => $result->reference,
            'pix_code' => $result->pixCode,
            'card_brand' => $result->cardBrand,
            'card_last4' => $result->cardLast4,
        ], fn ($value) => $value !== null);

        match ($result->status) {
            PaymentStatus::Approved => $payment->approve($attributes),
            PaymentStatus::Declined => $payment->decline($result->failureReason ?? 'Pagamento recusado.', $attributes),
            default => $payment->update($attributes), // Pix: segue pendente
        };
    }
}

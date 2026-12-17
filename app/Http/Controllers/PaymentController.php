<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Order;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    /** Restaurante: confirma que recebeu (Pix na conta ou dinheiro em mãos). */
    public function confirm(Order $order): RedirectResponse
    {
        $payment = $order->payment;

        if (! $payment) {
            return back()->withErrors(['payment' => 'Este pedido não tem registro de pagamento.']);
        }

        try {
            $payment->approve();
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Pagamento do pedido #'.$order->id.' confirmado.');
    }

    /** Restaurante: devolve o dinheiro de um pagamento aprovado. */
    public function refund(Order $order): RedirectResponse
    {
        $payment = $order->payment;

        if (! $payment) {
            return back()->withErrors(['payment' => 'Este pedido não tem registro de pagamento.']);
        }

        try {
            $payment->refund();
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Pagamento do pedido #'.$order->id.' reembolsado.');
    }

    /**
     * Cliente (ambiente de teste): simula a aprovação do Pix.
     * Só funciona com o gateway simulado e PAYMENTS_ALLOW_SIMULATION ligado.
     */
    public function simulate(string $token): JsonResponse
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();
        $payment = $order->payment;

        abort_unless(
            $payment
            && $payment->method === PaymentMethod::Pix
            && $payment->gateway === 'simulated'
            && config('pedeai.payments.allow_simulation'),
            404
        );

        try {
            $payment->approve();
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }
}

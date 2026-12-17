<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class OrderTrackingController extends Controller
{
    /**
     * Página de acompanhamento (acessível só com o token secreto).
     */
    public function show(string $token): Response
    {
        $order = $this->findOrder($token);
        $order->load(['items', 'histories']);

        return response()
            ->view('tracking.show', [
                'order' => $order,
                'payload' => $order->trackingPayload(),
                'firstName' => Str::of($order->customer_name)->trim()->before(' ')->toString(),
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * JSON consultado pela página a cada poucos segundos.
     */
    public function status(string $token): JsonResponse
    {
        $order = $this->findOrder($token);

        return response()
            ->json($order->trackingPayload())
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function findOrder(string $token): Order
    {
        return Order::where('tracking_token', $token)->firstOrFail();
    }
}

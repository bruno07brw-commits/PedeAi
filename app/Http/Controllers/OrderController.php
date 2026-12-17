<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\PlaceOrderService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class OrderController extends Controller
{
    /**
     * Recebe o checkout da vitrine e grava pedido + pagamento (JSON).
     */
    public function store(StoreOrderRequest $request, PlaceOrderService $service): JsonResponse
    {
        try {
            $result = $service->place($request->validated());
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            // Só a mensagem: nunca registre a requisição, ela pode conter dados de cartão
            Log::error('Falha ao salvar pedido: '.$e->getMessage());

            return response()->json([
                'message' => 'Não foi possível registrar o pedido. Tente novamente em instantes.',
            ], 500);
        }

        $order = $result['order'];
        $payment = $result['payment'];

        if ($payment->status === PaymentStatus::Declined) {
            return response()->json([
                'message' => 'Pagamento recusado: '.$payment->failure_reason.' Tente outro cartão ou outra forma de pagamento.',
                'payment_declined' => true,
            ], 422);
        }

        return response()->json(
            $service->responseBody($order, $payment),
            $result['duplicate'] ? 200 : 201
        );
    }

    /**
     * Painel admin: lista os pedidos recebidos.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::enum(OrderStatus::class)],
            'payment' => ['nullable', 'string', Rule::enum(PaymentMethod::class)],
            'payment_status' => ['nullable', 'string', Rule::enum(PaymentStatus::class)],
            'period' => ['nullable', 'string', Rule::in(['today', '7', '15', '30', '90'])],
        ]);

        $search = trim($filters['search'] ?? '');
        $payment = $filters['payment'] ?? '';
        $paymentStatus = $filters['payment_status'] ?? '';
        $period = $filters['period'] ?? '';

        $status = OrderStatus::tryFrom(
            $filters['status'] ?? ''
        );

        $query = Order::query();

        // Pesquisa por número, nome ou telefone
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', '%'.$search.'%');

                $number = ltrim($search, '#');

                if (ctype_digit($number)) {
                    $q->orWhere('id', $number);
                }

                $digits = preg_replace('/\D/', '', $search);

                if (strlen($digits) >= 4) {
                    $q->orWhere(
                        'customer_phone',
                        'like',
                        '%'.$digits.'%'
                    );
                }
            });
        }

        // Filtro por forma de pagamento
        if ($payment !== '') {
            $query->whereHas('payment', function ($q) use ($payment) {
                $q->where('method', $payment);
            });
        }

        // Filtro por situação do pagamento
        if ($paymentStatus !== '') {
            $query->whereHas('payment', function ($q) use ($paymentStatus) {
                $q->where('status', $paymentStatus);
            });
        }

        // Filtro por período
        if ($period === 'today') {
            $query->whereBetween('created_at', [
                now()->startOfDay(),
                now()->endOfDay(),
            ]);
        } elseif (in_array($period, ['7', '15', '30', '90'], true)) {
            $query->whereBetween('created_at', [
                now()->subDays((int) $period - 1)->startOfDay(),
                now()->endOfDay(),
            ]);
        }

        // Indicadores respeitam os filtros de pesquisa,
        // pagamento e período, independentemente do status.
        $counts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $orders = (clone $query)
            ->with([
                'items.product',
                'payment',
                'delivery.courier.user',
            ])
            ->when(
                $status,
                fn ($q) => $q->where('status', $status->value)
            )
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'currentStatus' => $status,
            'counts' => $counts,
            'search' => $search,
            'payment' => $payment,
            'paymentStatus' => $paymentStatus,
            'period' => $period,
            'paymentMethods' => PaymentMethod::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    /**
     * Painel admin: atualização automática dos pedidos.
     */
    public function updates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $afterId = (int) ($data['after_id'] ?? 0);

        $latestId = (int) Order::max('id');

        $newOrders = $request->has('after_id')
            ? Order::query()
                ->where('id', '>', $afterId)
                ->where('id', '<=', $latestId)
                ->count()
            : 0;

        return response()->json([
            'latest_id' => $latestId,
            'new_orders' => $newOrders,
            'checked_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Painel admin: detalhes completos de um pedido.
     */
    public function show(Order $order)
    {
        $order->load([
            'items.product',
            'payment',
            'histories.user',
            'delivery.courier.user',
        ]);

        return view('admin.order-show', compact('order'));
    }

    /**
     * Painel admin: aceita, avança ou cancela um pedido.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $order->transitionTo(
                OrderStatus::from($data['status']),
                $data['note'] ?? null,
                $request->user()->id
            );
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Pedido #'.$order->id.' atualizado: '.$order->status->label().'.');
    }
}

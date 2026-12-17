<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $days = (int) $request->query('period', 7);

        if (! in_array($days, [7, 15, 30, 90], true)) {
            $days = 7;
        }

        $end = now()->endOfDay();
        $start = now()->subDays($days - 1)->startOfDay();

        $orders = Order::query()
            ->whereBetween('created_at', [$start, $end]);

        $payments = Payment::query()
            ->where('status', PaymentStatus::Approved->value)
            ->whereBetween('paid_at', [$start, $end])
            ->whereHas('order', function ($query) {
                $query->where(
                    'status',
                    '!=',
                    OrderStatus::Cancelled->value
                );
            });

        $revenue = (float) (clone $payments)->sum('amount');
        $paidOrders = (clone $payments)->count();

        $totalOrders = (clone $orders)->count();

        $deliveredOrders = (clone $orders)
            ->where('status', OrderStatus::Delivered->value)
            ->count();

        $pendingOrders = (clone $orders)
            ->where('status', OrderStatus::Pending->value)
            ->count();

        $preparingOrders = (clone $orders)
            ->where('status', OrderStatus::Preparing->value)
            ->count();

        $cancelledOrders = (clone $orders)
            ->where('status', OrderStatus::Cancelled->value)
            ->count();

        $ticketAverage = $paidOrders > 0
            ? $revenue / $paidOrders
            : 0;

        $stats = [
            'revenue' => $revenue,
            'orders' => $totalOrders,
            'ticket' => $ticketAverage,
            'delivered' => $deliveredOrders,
            'pending' => $pendingOrders,
            'preparing' => $preparingOrders,
            'cancelled' => $cancelledOrders,
        ];

        // Faturamento diário
        $dailyRevenue = (clone $payments)
            ->selectRaw('DATE(paid_at) as day, SUM(amount) as total')
            ->groupByRaw('DATE(paid_at)')
            ->pluck('total', 'day');

        $revenueLabels = [];
        $revenueValues = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);

            $revenueLabels[] = $date->format('d/m');

            $revenueValues[] = (float) (
                $dailyRevenue[$date->format('Y-m-d')] ?? 0
            );
        }

        // Distribuição dos pedidos
        $statusCounts = (clone $orders)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusLabels = [];
        $statusValues = [];

        foreach (OrderStatus::cases() as $status) {
            $statusLabels[] = $status->label();
            $statusValues[] = (int) (
                $statusCounts[$status->value] ?? 0
            );
        }

        // Formas de pagamento
        $paymentTotals = (clone $payments)
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        $paymentLabels = [];
        $paymentValues = [];

        foreach (PaymentMethod::cases() as $method) {
            $paymentLabels[] = $method->label();

            $paymentValues[] = (float) (
                $paymentTotals[$method->value] ?? 0
            );
        }

        // Produtos mais vendidos em pedidos pagos
        $topProducts = OrderItem::query()
            ->whereIn(
                'order_id',
                (clone $payments)->select('order_id')
            )
            ->selectRaw(
                'product_name,
                SUM(quantity) as quantity_sold,
                SUM(total) as revenue'
            )
            ->groupBy('product_name')
            ->orderByDesc('quantity_sold')
            ->limit(5)
            ->get();

        // Pedidos recentes do período
        $recentOrders = (clone $orders)
            ->with('payment')
            ->latest()
            ->latest('id')
            ->limit(6)
            ->get();

        $charts = [
            'revenue' => [
                'labels' => $revenueLabels,
                'values' => $revenueValues,
            ],
            'statuses' => [
                'labels' => $statusLabels,
                'values' => $statusValues,
            ],
            'payments' => [
                'labels' => $paymentLabels,
                'values' => $paymentValues,
            ],
        ];

        return view('admin.dashboard', compact(
            'days',
            'stats',
            'charts',
            'topProducts',
            'recentOrders'
        ));
    }
}

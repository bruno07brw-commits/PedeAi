<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\DeliveryPerson;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    /** O entregador logado (definido pelo middleware EnsureUserIsCourier). */
    private function courier(Request $request): DeliveryPerson
    {
        return $request->attributes->get('courier');
    }

    /** Garante que a entrega pertence ao entregador logado. */
    private function ensureOwnDelivery(Delivery $delivery, DeliveryPerson $courier): void
    {
        abort_unless($delivery->delivery_person_id === $courier->id, 403);
    }

    public function index(Request $request)
    {
        $courier = $this->courier($request)->load('user');

        // Entregas que ESTE entregador aceitou: aqui ele vê os dados completos
        $current = $courier->deliveries()
            ->whereIn('status', [DeliveryStatus::Accepted->value, DeliveryStatus::PickedUp->value])
            ->with('order.items')
            ->oldest('accepted_at')
            ->get();

        // Entregas livres: a view mostra só bairro, itens e valor
        $available = Delivery::query()
            ->where('status', DeliveryStatus::Available->value)
            ->whereNull('delivery_person_id')
            ->with('order.items')
            ->oldest('available_at')
            ->get();

        $stats = [
            'today' => $courier->deliveries()
                ->where('status', DeliveryStatus::Delivered->value)
                ->whereDate('delivered_at', today())
                ->count(),
            'total' => $courier->deliveries()
                ->where('status', DeliveryStatus::Delivered->value)
                ->count(),
            'active' => $current->count(),
        ];

        return view('courier.dashboard', compact('courier', 'current', 'available', 'stats'));
    }

    public function history(Request $request)
    {
        $courier = $this->courier($request)->load('user');

        $delivered = fn () => $courier->deliveries()->where('status', DeliveryStatus::Delivered->value);

        $totals = [
            'today' => $delivered()->whereDate('delivered_at', today())->count(),
            'week' => $delivered()->whereBetween('delivered_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'total' => $delivered()->count(),
        ];

        $deliveries = $delivered()
            ->with('order')
            ->latest('delivered_at')
            ->paginate(15);

        return view('courier.history', compact('courier', 'deliveries', 'totals'));
    }

    public function toggleAvailability(Request $request): RedirectResponse
    {
        $courier = $this->courier($request);
        $courier->update(['is_available' => ! $courier->is_available]);

        return back()->with(
            'success',
            $courier->is_available ? 'Você está disponível para novas entregas.' : 'Você está indisponível.'
        );
    }

    public function accept(Request $request, Delivery $delivery): RedirectResponse
    {
        try {
            $delivery->accept($this->courier($request));
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Entrega aceita! Vá até o restaurante para retirar o pedido.');
    }

    public function pickup(Request $request, Delivery $delivery): RedirectResponse
    {
        $courier = $this->courier($request);
        $this->ensureOwnDelivery($delivery, $courier);

        try {
            $delivery->startPickup($courier, $request->user()->id);
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Entrega iniciada. O cliente já foi avisado que o pedido saiu.');
    }

    public function complete(Request $request, Delivery $delivery): RedirectResponse
    {
        $courier = $this->courier($request);
        $this->ensureOwnDelivery($delivery, $courier);

        try {
            $delivery->complete($courier, $request->user()->id);
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Entrega concluída. Bom trabalho!');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\DeliveryPerson;
use App\Models\Order;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminDeliveryController extends Controller
{
    /** Entregas em andamento + lista de entregadores. */
    public function index()
    {
        $active = Delivery::query()
            ->whereIn('status', DeliveryStatus::activeValues())
            ->with(['order', 'courier.user'])
            ->oldest('available_at')
            ->get();

        $couriers = DeliveryPerson::query()
            ->with('user')
            ->withCount(['deliveries as delivered_count' => fn ($query) => $query->where('status', DeliveryStatus::Delivered->value)])
            ->orderBy('is_approved')
            ->latest()
            ->get();

        return view('admin.deliveries', compact('active', 'couriers'));
    }

    public function publish(Order $order): RedirectResponse
    {
        try {
            Delivery::publish($order);
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Pedido #'.$order->id.' disponibilizado para os entregadores.');
    }

    public function withdraw(Order $order): RedirectResponse
    {
        $delivery = $order->delivery;

        if (! $delivery) {
            return back()->withErrors(['delivery' => 'Este pedido não tem entrega disponibilizada.']);
        }

        try {
            $delivery->withdraw();
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Pedido #'.$order->id.' retirado da lista de entregas.');
    }

    public function release(Order $order): RedirectResponse
    {
        $delivery = $order->delivery;

        if (! $delivery) {
            return back()->withErrors(['delivery' => 'Este pedido não tem entrega disponibilizada.']);
        }

        try {
            $delivery->releaseCourier();
        } catch (DomainException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        return back()->with('success', 'Entrega do pedido #'.$order->id.' voltou para a lista de disponíveis.');
    }

    public function approveCourier(DeliveryPerson $courier): RedirectResponse
    {
        $courier->update(['is_approved' => true]);

        return back()->with('success', 'Entregador aprovado: '.$courier->user->name.'.');
    }

    public function blockCourier(DeliveryPerson $courier): RedirectResponse
    {
        DB::transaction(function () use ($courier) {
            $courier->update(['is_approved' => false, 'is_available' => false]);

            // Entregas aceitas e ainda não retiradas voltam para a lista
            Delivery::query()
                ->where('delivery_person_id', $courier->id)
                ->where('status', DeliveryStatus::Accepted->value)
                ->update([
                    'status' => DeliveryStatus::Available->value,
                    'delivery_person_id' => null,
                    'accepted_at' => null,
                ]);
        });

        return back()->with('success', 'Entregador bloqueado: '.$courier->user->name.'.');
    }
}

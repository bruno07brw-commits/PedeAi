<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Delivery extends Model
{
    /** Quantas entregas um entregador pode ter em andamento ao mesmo tempo. */
    public const MAX_ACTIVE_PER_COURIER = 2;

    protected $fillable = [
        'order_id',
        'delivery_person_id',
        'status',
        'available_at',
        'accepted_at',
        'picked_up_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'available_at' => 'datetime',
            'accepted_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(DeliveryPerson::class, 'delivery_person_id');
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /**
     * Restaurante: disponibiliza um pedido "Em preparo" para os entregadores.
     *
     * @throws DomainException
     */
    public static function publish(Order $order): self
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($locked->status !== OrderStatus::Preparing) {
                throw new DomainException('Só é possível disponibilizar para entrega um pedido "Em preparo".');
            }

            if (static::query()->where('order_id', $locked->id)->exists()) {
                throw new DomainException('Este pedido já foi disponibilizado para entrega.');
            }

            return static::create([
                'order_id' => $locked->id,
                'status' => DeliveryStatus::Available,
                'available_at' => now(),
            ]);
        });
    }

    /**
     * Entregador: aceita a entrega. O UPDATE condicional garante que só um
     * entregador consiga, mesmo com dois cliques ao mesmo tempo.
     *
     * @throws DomainException
     */
    public function accept(DeliveryPerson $courier): void
    {
        DB::transaction(function () use ($courier) {
            // Trava a linha do entregador: ele não aceita duas entregas ao mesmo tempo
            $lockedCourier = DeliveryPerson::query()->lockForUpdate()->findOrFail($courier->id);

            if (! $lockedCourier->is_approved) {
                throw new DomainException('Seu cadastro não está liberado para entregas.');
            }

            if (! $lockedCourier->is_available) {
                throw new DomainException('Fique "Disponível" para aceitar entregas.');
            }

            if ($lockedCourier->activeDeliveriesCount() >= self::MAX_ACTIVE_PER_COURIER) {
                throw new DomainException('Você já tem '.self::MAX_ACTIVE_PER_COURIER.' entregas em andamento. Conclua uma antes de aceitar outra.');
            }

            $claimed = static::query()
                ->whereKey($this->getKey())
                ->where('status', DeliveryStatus::Available->value)
                ->whereNull('delivery_person_id')
                ->update([
                    'status' => DeliveryStatus::Accepted->value,
                    'delivery_person_id' => $lockedCourier->id,
                    'accepted_at' => now(),
                ]);

            if ($claimed === 0) {
                throw new DomainException('Esta entrega já foi aceita por outro entregador ou não está mais disponível.');
            }
        });

        $this->refresh();
    }

    /**
     * Entregador: retirou o pedido no restaurante. O pedido passa a "Saiu para entrega".
     *
     * @throws DomainException
     */
    public function startPickup(DeliveryPerson $courier, ?int $userId = null): void
    {
        DB::transaction(function () use ($courier, $userId) {
            $changed = static::query()
                ->whereKey($this->getKey())
                ->where('delivery_person_id', $courier->id)
                ->where('status', DeliveryStatus::Accepted->value)
                ->update([
                    'status' => DeliveryStatus::PickedUp->value,
                    'picked_up_at' => now(),
                ]);

            if ($changed === 0) {
                throw new DomainException('Não foi possível iniciar esta entrega. Atualize a página.');
            }

            $this->order->transitionTo(OrderStatus::OutForDelivery, null, $userId, true);
        });

        $this->refresh();
    }

    /**
     * Entregador: concluiu a entrega. O pedido passa a "Entregue".
     *
     * @throws DomainException
     */
    public function complete(DeliveryPerson $courier, ?int $userId = null): void
    {
        DB::transaction(function () use ($courier, $userId) {
            $changed = static::query()
                ->whereKey($this->getKey())
                ->where('delivery_person_id', $courier->id)
                ->where('status', DeliveryStatus::PickedUp->value)
                ->update([
                    'status' => DeliveryStatus::Delivered->value,
                    'delivered_at' => now(),
                ]);

            if ($changed === 0) {
                throw new DomainException('Não foi possível concluir esta entrega. Atualize a página.');
            }

            $this->order->transitionTo(OrderStatus::Delivered, null, $userId, true);
        });

        $this->refresh();
    }

    /**
     * Restaurante: devolve uma entrega aceita (ainda não retirada) para a lista.
     *
     * @throws DomainException
     */
    public function releaseCourier(): void
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', DeliveryStatus::Accepted->value)
            ->update([
                'status' => DeliveryStatus::Available->value,
                'delivery_person_id' => null,
                'accepted_at' => null,
            ]);

        if ($changed === 0) {
            throw new DomainException('Só é possível liberar uma entrega aceita que ainda não foi retirada.');
        }

        $this->refresh();
    }

    /**
     * Restaurante: tira da lista uma entrega que ninguém aceitou.
     *
     * @throws DomainException
     */
    public function withdraw(): void
    {
        $deleted = static::query()
            ->whereKey($this->getKey())
            ->where('status', DeliveryStatus::Available->value)
            ->delete();

        if ($deleted === 0) {
            throw new DomainException('Só é possível retirar da lista uma entrega que ninguém aceitou.');
        }
    }
}

<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPerson extends Model
{
    public const VEHICLES = [
        'moto' => 'Moto',
        'bicicleta' => 'Bicicleta',
        'carro' => 'Carro',
        'a_pe' => 'A pé',
    ];

    protected $table = 'delivery_persons';

    protected $fillable = [
        'user_id',
        'phone',
        'vehicle_type',
        'is_available',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'is_approved' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'delivery_person_id');
    }

    public function vehicleLabel(): string
    {
        return self::VEHICLES[$this->vehicle_type] ?? $this->vehicle_type;
    }

    public function getFormattedPhoneAttribute(): string
    {
        $digits = (string) $this->phone;

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return $digits;
    }

    /** Entregas aceitas e ainda não concluídas. */
    public function activeDeliveriesCount(): int
    {
        return $this->deliveries()
            ->whereIn('status', [DeliveryStatus::Accepted->value, DeliveryStatus::PickedUp->value])
            ->count();
    }
}

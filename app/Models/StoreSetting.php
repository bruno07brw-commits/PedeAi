<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
    public const CACHE_KEY = 'store.settings';

    protected $fillable = [
        'name',
        'description',
        'logo_path',
        'cover_path',
        'primary_color',
        'secondary_color',
        'address',
        'phone',
        'whatsapp',
        'instagram_url',
        'facebook_url',
        'tiktok_url',
        'delivery_fee',
        'min_order',
        'eta_min',
        'eta_max',
        'timezone',
        'manual_mode',
        'closed_message',
        'closed_until',
    ];

    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'min_order' => 'decimal:2',
            'eta_min' => 'integer',
            'eta_max' => 'integer',
            'closed_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function setClosedUntilAttribute($value): void
    {
        $this->attributes['closed_until'] = $value === null
            ? null
            : Carbon::parse(
                $value,
                $this->timezone ?? config('app.timezone')
            )->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    /** A loja é uma só: existe sempre uma única linha de configurações. */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'name' => 'PedeAí',
            'phone' => config('pedeai.whatsapp_number'),
            'whatsapp' => config('pedeai.whatsapp_number'),
            'delivery_fee' => (float) config('pedeai.delivery_fee', 5),
            'timezone' => config('app.timezone') !== 'UTC'
                ? config('app.timezone')
                : 'America/Sao_Paulo',
        ]);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_path ? asset('storage/'.$this->cover_path) : null;
    }

    public function getEtaLabelAttribute(): string
    {
        return $this->eta_min === $this->eta_max
            ? $this->eta_min.' min'
            : $this->eta_min.'–'.$this->eta_max.' min';
    }

    public function getFormattedPhoneAttribute(): ?string
    {
        $digits = (string) $this->phone;

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) > 11 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        return match (strlen($digits)) {
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            default => $digits,
        };
    }
}

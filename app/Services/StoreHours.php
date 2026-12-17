<?php

namespace App\Services;

use App\Models\BusinessHour;
use App\Models\SpecialDate;
use App\Models\StoreSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

class StoreHours
{
    private const WEEKDAYS = [
        'domingo', 'segunda-feira', 'terça-feira', 'quarta-feira',
        'quinta-feira', 'sexta-feira', 'sábado',
    ];

    private const LABELS = [
        1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira',
        4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 0 => 'Domingo',
    ];

    /** Agora, no fuso horário da loja. */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::instance(now())->setTimezone(StoreSetting::current()->timezone);
    }

    /**
     * Situação da loja. Ordem de prioridade:
     * fechamento temporário, fechada manual, aberta manual e, por fim, os horários.
     *
     * @return array{is_open: bool, mode: string, message: ?string, next_open: ?string, closes_at: ?string}
     */
    public function status(?CarbonInterface $at = null): array
    {
        $settings = StoreSetting::current();
        $now = $at
            ? CarbonImmutable::instance($at)->setTimezone($settings->timezone)
            : $this->now();

        $scheduled = $this->scheduled($now);

        // 1) Fechamento temporário (volta sozinha no horário combinado)
        if ($settings->closed_until && $settings->closed_until->greaterThan($now)) {
            $reopen = CarbonImmutable::instance($settings->closed_until)->setTimezone($settings->timezone);

            return $this->result(
                false,
                'temporary_closed',
                $settings->closed_message ?: 'Fechada temporariamente.',
                $this->describe($reopen, $now)
            );
        }

        // 2) Fechada manualmente
        if ($settings->manual_mode === 'closed') {
            return $this->result(false, 'manual_closed', $settings->closed_message ?: 'Estamos fechados no momento.');
        }

        // 3) Aberta manualmente (mesmo fora do horário)
        if ($settings->manual_mode === 'open') {
            return $this->result(
                true,
                'manual_open',
                $scheduled['open'] ? null : 'Aberta manualmente fora do horário habitual.',
                null,
                $scheduled['open'] ? $scheduled['closes']?->format('H:i') : null
            );
        }

        // 4) Automática, conforme os horários cadastrados
        if ($scheduled['open']) {
            return $this->result(true, 'auto', null, null, $scheduled['closes']?->format('H:i'));
        }

        return $this->result(
            false,
            'auto',
            $scheduled['note'],
            $scheduled['next'] ? $this->describe($scheduled['next'], $now) : null
        );
    }

    public function isOpen(): bool
    {
        return $this->status()['is_open'];
    }

    /** Texto para o cliente quando o pedido é recusado por loja fechada. */
    public function closedText(array $status): string
    {
        $text = 'A loja está fechada no momento.';

        if (! empty($status['message'])) {
            $text .= ' '.rtrim($status['message'], '.').'.';
        }

        if (! empty($status['next_open'])) {
            $text .= ' Abrimos '.$status['next_open'].'.';
        }

        return $text;
    }

    /**
     * Botão abrir/fechar do painel. Ao abrir, volta para o automático quando
     * os horários já mandam abrir; senão, força a abertura.
     */
    public function setOpen(bool $open): void
    {
        $settings = StoreSetting::query()->firstOrFail();
        $scheduledOpen = $this->scheduled($this->now())['open'];

        $settings->update([
            'manual_mode' => $open ? ($scheduledOpen ? 'auto' : 'open') : 'closed',
            'closed_until' => null,
        ]);
    }

    /** Os sete dias, de segunda a domingo, para exibir e editar. */
    public function weekly(): array
    {
        $rows = $this->weeklyRows();
        $today = $this->now()->dayOfWeek;
        $result = [];

        foreach ([1, 2, 3, 4, 5, 6, 0] as $weekday) {
            $row = $rows[$weekday] ?? ['is_open' => true, 'opens_at' => '00:00:00', 'closes_at' => '00:00:00'];
            $opens = substr((string) $row['opens_at'], 0, 5);
            $closes = substr((string) $row['closes_at'], 0, 5);

            $result[] = [
                'weekday' => $weekday,
                'label' => self::LABELS[$weekday],
                'is_open' => (bool) $row['is_open'],
                'opens_at' => $opens,
                'closes_at' => $closes,
                'hours' => $this->hoursText((bool) $row['is_open'], $opens, $closes),
                'is_today' => $weekday === $today,
            ];
        }

        return $result;
    }

    /** Datas especiais (feriados) a partir de hoje. */
    public function upcomingSpecials(int $days = 60): array
    {
        $today = $this->now()->startOfDay();

        return SpecialDate::query()
            ->whereBetween('date', [$today->toDateString(), $today->addDays($days)->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(function (SpecialDate $special) {
                $date = CarbonImmutable::parse($special->date);

                return [
                    'id' => $special->id,
                    'date' => $date->format('d/m/Y'),
                    'weekday' => self::WEEKDAYS[$date->dayOfWeek],
                    'name' => $special->name,
                    'is_open' => (bool) $special->is_open,
                    'hours' => $this->hoursText(
                        (bool) $special->is_open,
                        substr((string) $special->opens_at, 0, 5),
                        substr((string) $special->closes_at, 0, 5)
                    ),
                ];
            })
            ->all();
    }

    // ===== Internos =====

    private function result(bool $open, string $mode, ?string $message = null, ?string $nextOpen = null, ?string $closesAt = null): array
    {
        return [
            'is_open' => $open,
            'mode' => $mode,
            'message' => $message,
            'next_open' => $nextOpen,
            'closes_at' => $closesAt,
        ];
    }

    /** Situação só pelos horários (sem o modo manual). */
    private function scheduled(CarbonImmutable $now): array
    {
        $weekly = $this->weeklyRows();
        $today = $now->startOfDay();

        $specials = SpecialDate::query()
            ->whereBetween('date', [$today->subDay()->toDateString(), $today->addDays(8)->toDateString()])
            ->get()
            ->mapWithKeys(fn (SpecialDate $s) => [
                (string) $s->date => [
                    'name' => $s->name,
                    'is_open' => (bool) $s->is_open,
                    'opens_at' => $s->opens_at,
                    'closes_at' => $s->closes_at,
                ],
            ])
            ->all();

        // Ontem (para horários que passam da meia-noite) e hoje
        foreach ([$today->subDay(), $today] as $day) {
            $period = $this->period($day, $weekly, $specials);

            if ($period && $now->greaterThanOrEqualTo($period['opens']) && $now->lessThan($period['closes'])) {
                return ['open' => true, 'closes' => $period['closes'], 'next' => null, 'note' => null];
            }
        }

        $note = 'Fora do horário de atendimento.';

        if (! $this->period($today, $weekly, $specials)) {
            $special = $specials[$today->toDateString()] ?? null;
            $note = $special ? 'Fechado hoje: '.$special['name'].'.' : 'Hoje não abrimos.';
        }

        // Próxima abertura (nos próximos 8 dias)
        for ($i = 0; $i <= 8; $i++) {
            $period = $this->period($today->addDays($i), $weekly, $specials);

            if ($period && $period['opens']->greaterThan($now)) {
                return ['open' => false, 'closes' => null, 'next' => $period['opens'], 'note' => $note];
            }
        }

        return ['open' => false, 'closes' => null, 'next' => null, 'note' => $note];
    }

    /** Período de funcionamento de um dia (data especial vence o horário semanal). */
    private function period(CarbonImmutable $day, array $weekly, array $specials): ?array
    {
        $special = $specials[$day->toDateString()] ?? null;

        $row = $special ?? ($weekly[$day->dayOfWeek] ?? ['is_open' => true, 'opens_at' => '00:00:00', 'closes_at' => '00:00:00']);

        if (! $row['is_open'] || ! $row['opens_at'] || ! $row['closes_at']) {
            return null;
        }

        $opens = $day->setTimeFromTimeString($row['opens_at']);
        $closes = $day->setTimeFromTimeString($row['closes_at']);

        // Fechamento igual ou antes da abertura = vai até o dia seguinte (24 h se forem iguais)
        if ($closes->lessThanOrEqualTo($opens)) {
            $closes = $closes->addDay();
        }

        return ['opens' => $opens, 'closes' => $closes];
    }

    private function weeklyRows(): array
    {
        return Cache::rememberForever(BusinessHour::CACHE_KEY, function () {
            return BusinessHour::query()->get()->mapWithKeys(fn (BusinessHour $hour) => [
                (int) $hour->weekday => [
                    'is_open' => (bool) $hour->is_open,
                    'opens_at' => $hour->opens_at,
                    'closes_at' => $hour->closes_at,
                ],
            ])->all();
        });
    }

    private function describe(CarbonImmutable $at, CarbonImmutable $now): string
    {
        $time = $at->format('H:i');
        $days = (int) round($now->startOfDay()->diffInDays($at->startOfDay()));

        return match (true) {
            $days <= 0 => "hoje às {$time}",
            $days === 1 => "amanhã às {$time}",
            default => self::WEEKDAYS[$at->dayOfWeek]." às {$time}",
        };
    }

    private function hoursText(bool $open, string $opens, string $closes): string
    {
        if (! $open) {
            return 'Fechado';
        }

        if ($opens === $closes) {
            return '24 horas';
        }

        return $opens.' às '.$closes.($closes < $opens ? ' (dia seguinte)' : '');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStoreSettingsRequest;
use App\Models\BusinessHour;
use App\Models\SpecialDate;
use App\Models\StoreSetting;
use App\Services\BrandImageStore;
use App\Services\StoreHours;
use App\Support\ColorPalette;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    private const TIMEZONES = [
        'America/Sao_Paulo' => 'Brasília (São Paulo, Rio, Minas, Sul)',
        'America/Fortaleza' => 'Fortaleza',
        'America/Recife' => 'Recife',
        'America/Bahia' => 'Salvador',
        'America/Belem' => 'Belém',
        'America/Manaus' => 'Manaus',
        'America/Cuiaba' => 'Cuiabá',
        'America/Campo_Grande' => 'Campo Grande',
        'America/Rio_Branco' => 'Rio Branco',
        'America/Noronha' => 'Fernando de Noronha',
    ];

    public function settings()
    {
        $settings = StoreSetting::current();

        return view('admin.store.settings', [
            'settings' => $settings,
            'shades' => ColorPalette::shades($settings->primary_color),
            'timezones' => self::TIMEZONES,
        ]);
    }

    public function updateSettings(UpdateStoreSettingsRequest $request, BrandImageStore $images): RedirectResponse
    {
        $settings = StoreSetting::query()->firstOrFail();
        $attributes = Arr::except($request->validated(), ['logo', 'cover', 'remove_logo', 'remove_cover']);

        foreach (['logo' => 512, 'cover' => 1600] as $field => $maxWidth) {
            $column = $field.'_path';

            if ($request->hasFile($field)) {
                $images->delete($settings->{$column});
                $attributes[$column] = $images->store($request->file($field), 'branding', $maxWidth);
            } elseif ($request->boolean('remove_'.$field)) {
                $images->delete($settings->{$column});
                $attributes[$column] = null;
            }
        }

        $settings->update($attributes);

        return redirect()->route('admin.store.settings')
            ->with('success', 'Configurações salvas. A vitrine já está atualizada.');
    }

    public function hours(StoreHours $hours)
    {
        return view('admin.store.hours', [
            'settings' => StoreSetting::current(),
            'status' => $hours->status(),
            'weekly' => $hours->weekly(),
            'specials' => $hours->upcomingSpecials(365),
        ]);
    }

    public function updateHours(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'hours' => ['required', 'array'],
                'hours.*.is_open' => ['nullable', 'boolean'],
                'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
                'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            ],
            ['date_format' => 'Use o formato de hora HH:MM.']
        );

        foreach (range(0, 6) as $weekday) {
            $row = $data['hours'][$weekday] ?? null;

            if ($row === null) {
                throw ValidationException::withMessages(['hours' => 'Dados dos horários incompletos.']);
            }

            $isOpen = (bool) ($row['is_open'] ?? false);

            if ($isOpen && (empty($row['opens_at']) || empty($row['closes_at']))) {
                throw ValidationException::withMessages([
                    "hours.{$weekday}.opens_at" => 'Informe a abertura e o fechamento dos dias abertos.',
                ]);
            }

            BusinessHour::updateOrCreate(
                ['weekday' => $weekday],
                [
                    'is_open' => $isOpen,
                    'opens_at' => $isOpen ? $row['opens_at'] : null,
                    'closes_at' => $isOpen ? $row['closes_at'] : null,
                ]
            );
        }

        return redirect()->route('admin.store.hours')->with('success', 'Horários de funcionamento salvos.');
    }

    public function storeSpecial(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'unique:special_dates,date'],
                'name' => ['required', 'string', 'max:80'],
                'is_open' => ['required', 'boolean'],
                'opens_at' => ['nullable', 'required_if:is_open,1', 'date_format:H:i'],
                'closes_at' => ['nullable', 'required_if:is_open,1', 'date_format:H:i'],
            ],
            [
                'date.unique' => 'Já existe uma data especial cadastrada para este dia.',
                'date.after_or_equal' => 'Escolha uma data de hoje em diante.',
                'required' => 'Preencha o campo :attribute.',
                'required_if' => 'Informe a abertura e o fechamento do horário especial.',
            ],
            ['date' => 'data', 'name' => 'nome']
        );

        $isOpen = (bool) $data['is_open'];

        SpecialDate::create([
            'date' => $data['date'],
            'name' => $data['name'],
            'is_open' => $isOpen,
            'opens_at' => $isOpen ? $data['opens_at'] : null,
            'closes_at' => $isOpen ? $data['closes_at'] : null,
        ]);

        return redirect()->route('admin.store.hours')->with('success', 'Data especial cadastrada.');
    }

    public function destroySpecial(SpecialDate $special): RedirectResponse
    {
        $special->delete();

        return redirect()->route('admin.store.hours')->with('success', 'Data especial removida.');
    }

    /** Botão do menu: fecha a loja se estiver aberta, abre se estiver fechada. */
    public function toggle(StoreHours $hours): RedirectResponse
    {
        $open = $hours->status()['is_open'];

        $hours->setOpen(! $open);

        return back()->with('success', $open ? 'Loja fechada. Novos pedidos estão bloqueados.' : 'Loja aberta. Novos pedidos liberados.');
    }

    /** Modo manual e fechamento temporário. */
    public function updateMode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['auto', 'open', 'closed'])],
            'closed_message' => ['nullable', 'string', 'max:200'],
            'closed_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
        ]);

        $settings = StoreSetting::query()->firstOrFail();
        $update = [];

        // A mensagem só muda quando o formulário a envia
        if ($request->has('closed_message')) {
            $update['closed_message'] = filled($data['closed_message'] ?? null) ? trim($data['closed_message']) : null;
        }

        if (! empty($data['closed_minutes'])) {
            $update += [
                'manual_mode' => 'auto',
                'closed_until' => now()->addMinutes((int) $data['closed_minutes']),
            ];
            $message = 'Loja fechada temporariamente por '.$data['closed_minutes'].' minutos.';
        } else {
            $update += ['manual_mode' => $data['mode'], 'closed_until' => null];
            $message = match ($data['mode']) {
                'open' => 'Loja aberta manualmente.',
                'closed' => 'Loja fechada até você reabrir.',
                default => 'Loja voltou ao modo automático (horários).',
            };
        }

        $settings->update($update);

        return redirect()->route('admin.store.hours')->with('success', $message);
    }
}

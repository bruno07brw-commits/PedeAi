<?php

namespace App\Http\Controllers;

use App\Models\DeliveryPerson;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourierAuthController extends Controller
{
    public function showLogin()
    {
        return view('courier.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $credentials = $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ],
            [
                'required' => 'Preencha o campo :attribute.',
                'email' => 'Informe um e-mail válido.',
            ],
            [
                'email' => 'e-mail',
                'password' => 'senha',
            ]
        );

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        $request->session()->regenerate();

        $courier = DeliveryPerson::where('user_id', Auth::id())->first();

        if (! $courier || ! $courier->is_approved) {
            $message = $courier
                ? 'Seu cadastro ainda está em análise. Aguarde a aprovação do restaurante.'
                : 'Esta conta não é de entregador.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        return redirect()->intended(route('courier.dashboard'));
    }

    public function showRegister()
    {
        return view('courier.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // Normaliza telefone (só dígitos, sem 55) e e-mail (minúsculas)
        $phone = preg_replace('/\D+/', '', (string) $request->input('phone'));
        if (strlen($phone) > 11 && str_starts_with($phone, '55')) {
            $phone = substr($phone, 2);
        }

        $request->merge([
            'phone' => $phone,
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate(
            [
                'name' => ['required', 'string', 'max:80'],
                'email' => ['required', 'email', 'max:120', 'unique:users,email'],
                'phone' => ['required', 'digits_between:10,11'],
                'vehicle_type' => ['required', Rule::in(array_keys(DeliveryPerson::VEHICLES))],
                'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            ],
            [
                'required' => 'Preencha o campo :attribute.',
                'email' => 'Informe um e-mail válido.',
                'unique' => 'Este e-mail já está cadastrado.',
                'max' => 'O campo :attribute excede o tamanho máximo.',
                'min' => 'A senha precisa ter pelo menos 8 caracteres.',
                'confirmed' => 'A confirmação da senha não confere.',
                'digits_between' => 'Informe um telefone válido com DDD.',
                'in' => 'Escolha um tipo de veículo válido.',
            ],
            [
                'name' => 'nome',
                'email' => 'e-mail',
                'phone' => 'telefone',
                'vehicle_type' => 'tipo de veículo',
                'password' => 'senha',
            ]
        );

        DB::transaction(function () use ($data) {
            $user = (new User)->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->save();

            // Nasce pendente: só entra depois da aprovação do restaurante
            DeliveryPerson::create([
                'user_id' => $user->id,
                'phone' => $data['phone'],
                'vehicle_type' => $data['vehicle_type'],
                'is_available' => false,
                'is_approved' => false,
            ]);
        });

        return redirect()->route('courier.login')
            ->with('success', 'Cadastro enviado! Assim que o restaurante aprovar, você poderá entrar.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('courier.login');
    }
}

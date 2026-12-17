<?php

namespace App\Http\Middleware;

use App\Models\DeliveryPerson;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCourier
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('courier.login'));
        }

        $courier = DeliveryPerson::where('user_id', $user->id)->first();

        if (! $courier) {
            return redirect()->route('courier.login')
                ->withErrors(['email' => 'Esta conta não é de entregador.']);
        }

        // Cadastro bloqueado ou ainda não aprovado: encerra a sessão
        if (! $courier->is_approved) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('courier.login')
                ->withErrors(['email' => 'Acesso restrito a entregadores autorizados.']);
        }

        // Os controllers usam este entregador: ninguém acessa dados de outro
        $request->attributes->set('courier', $courier);

        return $next($request);
    }
}

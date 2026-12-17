<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Sem login: vai para a tela de login e depois volta para onde queria
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        // Logado, mas sem permissão (por exemplo, um entregador)
        abort_unless($user->is_admin, 403, 'Acesso restrito a administradores.');

        return $next($request);
    }
}

<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class EmpresaMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_if($user && !$user->ativo, 403);
        if ($user?->setores_colaborador && !$user->governaAcessos()) {
            abort_unless($request->is('api/v1/equipe/setores/*','api/v1/auth/me','api/v1/auth/logout','api/v1/auth/senha'), 403, 'Acesse o espaço dos seus setores.');
        }
        if ($user && ! $user->empresa->emTrialOuAtiva()) {
            return response()->json(['message' => 'Plano expirado. Renove sua assinatura.'], 402);
        }
        return $next($request);
    }
}

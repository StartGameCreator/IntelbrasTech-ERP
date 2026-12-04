<?php

namespace App\Http\Controllers\Api\V1\Sollar;

use App\Models\Usuario;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\{Cache, DB, Hash};

class MasterController
{
    private const COOKIE = 'sollar_master';
    private const PATH = '/api/v1/b2b/master';

    private function master(): ?Usuario
    {
        abort_unless(config('sollar.habilitado'), 503);
        $user = Usuario::with('perfil', 'empresa')->where('empresa_id', config('sollar.empresa_id'))
            ->whereKey(config('sollar.master_id'))->where('ativo', true)->first();

        return $user?->governaAcessos() && $user->empresa?->emTrialOuAtiva() ? $user : null;
    }

    private function chave(string $token): string
    {
        return 'sollar:master:'.hash('sha256', $token);
    }

    private function autenticar(Request $request): Usuario
    {
        $token = (string) $request->cookie(self::COOKIE);
        abort_unless(strlen($token) === 64, 401);
        $user = $this->master();
        $stamp = Cache::get($this->chave($token));
        abort_unless($user && is_string($stamp) && hash_equals($stamp, $this->assinatura($user)), 401);
        return $user;
    }

    private function assinatura(Usuario $user): string
    {
        return hash('sha256', $user->id.'|'.$user->senha);
    }

    public function entrar(Request $request): JsonResponse
    {
        $dados = $request->validate(['email' => 'required|email|max:254', 'senha' => 'required|string|max:256']);
        $user = $this->master();
        $valida = $user && Hash::check($dados['senha'], $user->senha);
        abort_unless($valida && strcasecmp(trim($dados['email']), $user->email) === 0, 401, 'E-mail ou senha inválidos.');
        $token = bin2hex(random_bytes(32));
        Cache::put($this->chave($token), $this->assinatura($user), now()->addHours(2));
        return response()->json(['nome' => $user->nome])->header('Cache-Control', 'no-store')
            ->cookie(self::COOKIE, $token, 120, self::PATH, null, true, true, false, 'strict');
    }

    public function painel(Request $request): JsonResponse
    {
        $user = $this->autenticar($request);
        $parceiros = DB::table('sollar_parceiros as p')->join('leads as l','l.id','=','p.lead_id')
            ->where('p.empresa_id',$user->empresa_id)->where('l.empresa_id',$user->empresa_id)
            ->orderByDesc('p.id')->paginate(30,['p.uuid','p.status','p.perfil','l.nome']);

        return response()->json(['nome' => $user->nome, 'parceiros' => $parceiros])->header('Cache-Control','no-store');
    }

    public function analisar(Request $request, string $uuid, ParceiroController $parceiros): JsonResponse
    {
        $user = $this->autenticar($request);
        $request->setUserResolver(fn () => $user);
        return $parceiros->analisar($request, $uuid);
    }

    public function sair(Request $request): JsonResponse
    {
        Cache::forget($this->chave((string) $request->cookie(self::COOKIE)));
        return response()->json(['ok' => true])->withoutCookie(self::COOKIE, self::PATH);
    }
}

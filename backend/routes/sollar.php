<?php

use App\Http\Controllers\Api\V1\Sollar\ParceiroController;
use App\Http\Requests\Sollar\CadastroParceiroRequest;
use App\Services\Sollar\CadastroParceiro;
use Illuminate\Support\Facades\{DB, Route};

Route::prefix('v1/b2b')->group(function () {
    Route::prefix('master')->group(function () {
        $controller = \App\Http\Controllers\Api\V1\Sollar\MasterController::class;
        Route::post('login', [$controller,'entrar'])->middleware('throttle:5,1');
        Route::get('painel', [$controller,'painel'])->middleware('throttle:60,1');
        Route::post('parceiros/{uuid}', [$controller,'analisar'])->whereUuid('uuid')->middleware('throttle:20,1');
        Route::post('sair', [$controller,'sair'])->middleware('throttle:60,1');
    });
    Route::patch('parceiros/{uuid}/analise', [ParceiroController::class,'analisar'])
        ->middleware(['auth:sanctum','empresa','can:crm.view']);
    Route::post('sessoes',[ParceiroController::class,'entrar'])->middleware('throttle:6,1');
    Route::post('sessoes/encerrar',[ParceiroController::class,'sair'])->middleware('throttle:60,1');
    Route::get('painel',[ParceiroController::class,'painel'])->middleware('throttle:60,1');
    Route::post('oportunidades',[ParceiroController::class,'oportunidade'])->middleware('throttle:15,1');
    Route::post('propostas',[ParceiroController::class,'proposta'])->middleware('throttle:15,1');
    Route::get('propostas/{uuid}/pdf',[ParceiroController::class,'documento'])->whereUuid('uuid')->middleware('throttle:30,1');
    Route::post('parceiros', function (CadastroParceiroRequest $request, CadastroParceiro $cadastro) {
        abort_unless(config('sollar.habilitado'), 503, 'Cadastros temporariamente indisponíveis.');
        $cadastro->registrar($request->validated());
        return response()->json(['message' => 'Solicitação recebida para análise comercial.'], 202);
    })->middleware('throttle:5,1');
    Route::get('crm/canal', function () {
        $empresa = request()->user()->empresa_id;
        $pipeline = config('sollar.habilitado')
            ? DB::table('sollar_canais')->where('empresa_id', $empresa)->value('pipeline_id')
            : null;
        return response()->json(['pipeline_id' => $pipeline]);
    })->middleware(['auth:sanctum', 'empresa', 'can:crm.view']);
});

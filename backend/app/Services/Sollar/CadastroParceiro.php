<?php

namespace App\Services\Sollar;

use App\Models\{CrmAtividade, Empresa, Lead, Pipeline, Usuario};
use Illuminate\Support\Facades\{Crypt, DB};
use Illuminate\Support\Str;

class CadastroParceiro
{
    public const ETAPAS = [
        'Novo integrador', 'Análise cadastral', 'Qualificação comercial', 'Parceiro aprovado',
        'Primeiro contato comercial', 'Solicitação de orçamento', 'Proposta enviada', 'Em negociação',
        'Aguardando pagamento ou financiamento', 'Venda realizada', 'Faturamento', 'Expedição',
        'Entrega', 'Pós-venda', 'Parceiro recorrente', 'Oportunidade perdida', 'Cancelada', 'Suspensa',
    ];

    public function registrar(array $dados): void
    {
        DB::transaction(function () use ($dados) {
            $empresa = Empresa::query()->whereKey(config('sollar.empresa_id'))->lockForUpdate()->first();
            abort_unless($empresa, 503, 'Canal comercial indisponível.');
            $responsavel = Usuario::query()->where('empresa_id', $empresa->id)
                ->whereKey(config('sollar.responsavel_id'))->first();
            abort_unless($responsavel, 503, 'Responsável comercial indisponível.');
            $hash = hash_hmac('sha256', $empresa->id.'|'.$dados['documento'], config('app.key'));
            $parceiros = DB::table('sollar_parceiros');
            if ((clone $parceiros)->where('empresa_id', $empresa->id)->where('documento_hash', $hash)->exists()) {
                return;
            }
            $pipelineId = DB::table('sollar_canais')->where('empresa_id', $empresa->id)->value('pipeline_id');
            if (!$pipelineId) {
                // Os fluxos legados escolhem o primeiro pipeline ativo automaticamente.
                $pipeline = Pipeline::create(['empresa_id' => $empresa->id, 'nome' => 'Negócios B2B', 'ativo' => false]);
                foreach (self::ETAPAS as $i => $nome) {
                    $pipeline->etapas()->create(['nome' => $nome, 'ordem' => $i + 1]);
                }
                $pipelineId = $pipeline->id;
                DB::table('sollar_canais')->insert(['empresa_id' => $empresa->id, 'pipeline_id' => $pipelineId]);
            }
            $pipeline = Pipeline::paraEmpresa($empresa->id)->findOrFail($pipelineId);
            $uuid = (string) Str::uuid();
            $lead = Lead::create([
                'empresa_id' => $empresa->id, 'responsavel_id' => $responsavel->id,
                'pipeline_id' => $pipeline->id, 'etapa_id' => $pipeline->etapas()->firstOrFail()->id,
                'nome' => $dados['nome'], 'email' => $dados['email'], 'telefone' => $dados['telefone'],
                'empresa_nome' => $dados['empresa_nome'] ?? null, 'origem' => 'SOLLAR.TECH',
                'titulo' => 'Cadastro de parceiro SOLLAR.TECH', 'entrou_etapa_em' => now(),
                'proxima_acao' => 'Analisar cadastro do parceiro', 'proxima_acao_em' => now(),
                'dados_extras' => ['canal' => 'B2B', 'parceiro' => $uuid, 'perfil' => $dados['perfil'],
                    'regiao' => $dados['regiao'], 'campanha' => $dados['campanha'] ?? null],
            ]);
            $parceiros->insert([
                'uuid' => $uuid, 'empresa_id' => $empresa->id, 'lead_id' => $lead->id,
                'documento_hash' => $hash, 'documento' => Crypt::encryptString($dados['documento']),
                'perfil' => $dados['perfil'], 'regiao' => $dados['regiao'], 'status' => 'aguardando_analise',
                'versao_termos' => 'cadastro-v1', 'aceite_em' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            CrmAtividade::create(['empresa_id' => $empresa->id, 'lead_id' => $lead->id,
                'usuario_id' => $responsavel->id, 'tipo' => 'tarefa', 'titulo' => 'Analisar cadastro SOLLAR.TECH',
                'status' => 'pendente', 'agendada_para' => now()]);
        }, 3);
    }
}

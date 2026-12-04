<?php

namespace App\Http\Controllers\Api\V1\Sollar;

use App\Models\{CrmAtividade, Lead, TabelaPreco};
use App\Services\Sollar\CatalogoComercial;
use App\Services\Sollar\Propostas;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ParceiroController
{
    private function habilitado(): void
    {
        abort_unless(config('sollar.habilitado'), 503);
    }

    public function analisar(Request $request, string $uuid): JsonResponse
    {
        $this->habilitado();
        abort_unless($request->user()->governaAcessos(), 403);
        $dados = $request->validate([
            'status' => ['required', Rule::in(['em_analise','documentacao_pendente','aprovado','reprovado','suspenso'])],
            'tabela_preco_id' => 'sometimes|nullable|integer',
        ]);
        return DB::transaction(function () use ($request, $uuid, $dados) {
            $p = DB::table('sollar_parceiros')->where('empresa_id', $request->user()->empresa_id)
                ->where('uuid', $uuid)->lockForUpdate()->first();
            abort_unless($p, 404);
            $tabela = $p->tabela_preco_id;
            if (array_key_exists('tabela_preco_id', $dados)) {
                $tabela = $dados['tabela_preco_id'];
                abort_if($tabela !== null && !TabelaPreco::paraEmpresa($p->empresa_id)->where('ativa',true)->whereKey($tabela)->exists(), 422, 'Tabela comercial indisponível.');
            }
            DB::table('sollar_parceiros')->where('id', $p->id)->update(['status' => $dados['status'], 'tabela_preco_id' => $tabela, 'updated_at' => now()]);
            DB::table('sollar_acessos')->where('parceiro_id', $p->id)->delete();
            $lead = Lead::paraEmpresa($p->empresa_id)->findOrFail($p->lead_id);
            $etapa = match ($dados['status']) {
                'aprovado' => 'Parceiro aprovado', 'reprovado' => 'Oportunidade perdida',
                'suspenso' => 'Suspensa', default => 'Análise cadastral',
            };
            $lead->update(['etapa_id' => $lead->pipeline->etapas()->where('nome', $etapa)->firstOrFail()->id, 'entrou_etapa_em' => now()]);
            CrmAtividade::create(['empresa_id' => $p->empresa_id,'lead_id' => $lead->id,
                'usuario_id' => $request->user()->id, 'tipo' => 'nota', 'titulo' => 'Análise cadastral: '.$dados['status'],
                'status' => 'concluida','concluida_em' => now()]);
            $convite = $dados['status'] === 'aprovado' ? $this->emitir($p->id, 'convite', 30) : null;
            return response()->json(['status' => $dados['status'], 'convite' => $convite])->header('Cache-Control','no-store');
        });
    }

    private function emitir(int $parceiro, string $tipo, int $minutos): string
    {
        $token = bin2hex(random_bytes(32));
        DB::table('sollar_acessos')->insert(['parceiro_id' => $parceiro, 'tipo' => $tipo,
            'digest' => hash('sha256', $token), 'expira_em' => now()->addMinutes($minutos)]);
        return $token;
    }

    private function parceiro(string $token, string $tipo): object
    {
        $this->habilitado();
        $digest = hash('sha256', $token);
        $acessos = DB::table('sollar_acessos')->where('digest', $digest)->where('tipo', $tipo)->where('expira_em','>',now());
        $id = (clone $acessos)->value('parceiro_id');
        $p = DB::table('sollar_parceiros')->where('id', $id)->where('empresa_id', config('sollar.empresa_id'))
            ->where('status','aprovado')->lockForUpdate()->first();
        abort_unless($p && (clone $acessos)->exists(), 401, 'Acesso inválido ou expirado.');
        return $p;
    }

    public function entrar(Request $request): JsonResponse
    {
        $dados = $request->validate(['convite' => 'required|string|size:64']);
        return DB::transaction(function () use ($dados) {
            $p = $this->parceiro($dados['convite'], 'convite');
            DB::table('sollar_acessos')->where('digest', hash('sha256', $dados['convite']))->delete();
            return response()->json(['token' => $this->emitir($p->id,'sessao',480)])->header('Cache-Control','no-store');
        });
    }

    public function sair(Request $request): JsonResponse
    {
        DB::table('sollar_acessos')->where('tipo','sessao')->where('digest',hash('sha256',(string)$request->bearerToken()))->delete();
        return response()->json(['message' => 'Sessão encerrada.']);
    }

    public function painel(Request $request, CatalogoComercial $catalogo): JsonResponse
    {
        return DB::transaction(function () use ($request,$catalogo) {
            $p = $this->parceiro((string)$request->bearerToken(), 'sessao');
            $lista = DB::table('sollar_oportunidades as o')->join('leads as l','l.id','=','o.lead_id')
                ->leftJoin('pipeline_etapas as e','e.id','=','l.etapa_id')->where('o.parceiro_id',$p->id)
                ->leftJoin('pedidos as ped','ped.id','=','o.pedido_id')
                ->where('l.empresa_id',$p->empresa_id)->orderByDesc('o.id')->get(['l.uuid','l.titulo','l.status','e.nome as etapa','l.created_at','l.dados_extras','ped.numero','ped.total','ped.status as status_pedido','ped.codigo_rastreio']);
            $produtos = $catalogo->produtos($p)->orderBy('produtos.nome')->get()->toBase()->map(fn($produto) => $produto->only(['id','sku','nome','ncm','preco']));
            $documentos = DB::table('sollar_propostas as pr')->join('sollar_oportunidades as o','o.id','=','pr.oportunidade_id')
                ->join('leads as l','l.id','=','o.lead_id')->where('o.parceiro_id',$p->id)
                ->orderBy('pr.id')->get(['pr.uuid','l.uuid as oportunidade'])->groupBy('oportunidade');
            foreach ($lista as $item) {
                $item->dimensionamento = json_decode($item->dados_extras ?? '{}', true)['dimensionamento'] ?? null;
                unset($item->dados_extras);
                $item->documentos = $documentos->get($item->uuid,collect())->pluck('uuid')->all();
            }
            return response()->json(['perfil'=>$p->perfil,'regiao'=>$p->regiao,'oportunidades'=>$lista,'produtos'=>$produtos])->header('Cache-Control','no-store');
        });
    }

    public function oportunidade(Request $request, CatalogoComercial $catalogo): JsonResponse
    {
        $dados = $request->validate([
            'titulo'=>'required|string|max:180','chave'=>'required|uuid','valor_estimado'=>'nullable|numeric|min:0|max:9999999999999.99',
            'itens'=>'sometimes|array|min:1|max:100','itens.*.produto_id'=>'required|integer|distinct',
            'itens.*.quantidade'=>'required|integer|between:1,99999','itens.*.preco_esperado'=>['required','regex:/^\d{1,11}(\.\d{1,4})?$/'],
            'dimensionamento'=>'sometimes|min:3|array:consumo_kwh,hsp,desempenho_pct,modulo_w',
            'dimensionamento.consumo_kwh'=>'required_with:dimensionamento|numeric|between:0.01,1000000000',
            'dimensionamento.hsp'=>'required_with:dimensionamento|numeric|between:0.01,24',
            'dimensionamento.desempenho_pct'=>'required_with:dimensionamento|numeric|between:0.01,100',
            'dimensionamento.modulo_w'=>'nullable|integer|between:1,100000',
        ]);
        return DB::transaction(function () use ($request,$dados,$catalogo) {
            $p = $this->parceiro((string)$request->bearerToken(), 'sessao');
            $vinculos = DB::table('sollar_oportunidades')->where('parceiro_id',$p->id)->where('chave',$dados['chave']);
            if ($vinculos->exists()) return response()->json(['message'=>'Oportunidade recebida.']);
            $origem = Lead::paraEmpresa($p->empresa_id)->findOrFail($p->lead_id);
            $pedido = isset($dados['itens']) ? $catalogo->orcamento($p,$origem->responsavel_id,$dados['itens']) : null;
            $extras = $origem->dados_extras ?? [];
            $resumo = null;
            if (!empty($dados['dimensionamento'])) {
                $d = $dados['dimensionamento'];
                $geracaoPorKwp = (365.25 / 12) * $d['hsp'] * ($d['desempenho_pct'] / 100);
                $potencia = $d['consumo_kwh'] / $geracaoPorKwp;
                $modulos = null;
                if (!empty($d['modulo_w'])) {
                    $modulos = (int) ceil($potencia * 1000 / $d['modulo_w']);
                    $potencia = $modulos * $d['modulo_w'] / 1000;
                }
                $mensal = $potencia * $geracaoPorKwp;
                $extras['dimensionamento'] = [...$d, 'kwp' => $potencia, 'modulos' => $modulos,
                    'mensal_kwh' => $mensal, 'anual_kwh' => $mensal * 12];
                $resumo = sprintf('Projeto on-grid · consumo %s kWh/mês · potência estimada %s kWp.',
                    $d['consumo_kwh'], number_format($potencia, 2, ',', '.'));
            }
            $lead = Lead::create([...$origem->only(['empresa_id','pipeline_id','nome','email','telefone','empresa_nome','responsavel_id','origem','dados_extras']),
                'etapa_id'=>$origem->pipeline->etapas()->where('nome','Solicitação de orçamento')->firstOrFail()->id,
                'titulo'=>$dados['titulo'],'valor_estimado'=>$pedido?->total ?? $dados['valor_estimado'] ?? null,'entrou_etapa_em'=>now(),
                'dados_extras'=>$extras,'necessidade'=>$resumo,'proxima_acao'=>'Preparar orçamento','proxima_acao_em'=>now()]);
            DB::table('sollar_oportunidades')->insert(['parceiro_id'=>$p->id,'lead_id'=>$lead->id,'chave'=>$dados['chave'],'pedido_id'=>$pedido?->id]);
            CrmAtividade::create(['empresa_id'=>$p->empresa_id,'lead_id'=>$lead->id,'usuario_id'=>$lead->responsavel_id,
                'tipo'=>'tarefa','titulo'=>'Preparar orçamento','status'=>'pendente','agendada_para'=>now()]);
            return response()->json(['message'=>'Oportunidade recebida.'],201);
        });
    }

    public function proposta(Request $request, Propostas $propostas): JsonResponse
    {
        $dados=$request->validate(['chave'=>'required|uuid','oportunidade'=>'required|uuid',
            'nome_cliente'=>'required|string|max:180','email_cliente'=>'required|email|max:150',
            'preco_final'=>'required|decimal:0,2|gt:0|max:9999999999999.99','validade'=>'required|date_format:Y-m-d|after_or_equal:today',
            'condicoes'=>'required|string|max:500']);
        return DB::transaction(function () use ($request,$dados,$propostas) {
            $p=$this->parceiro((string)$request->bearerToken(),'sessao');
            return response()->json(['uuid'=>$propostas->emitir($p,$dados)],201);
        });
    }

    public function documento(Request $request, string $uuid, Propostas $propostas)
    {
        return DB::transaction(fn() => $propostas->pdf($this->parceiro((string)$request->bearerToken(),'sessao'),$uuid));
    }
}

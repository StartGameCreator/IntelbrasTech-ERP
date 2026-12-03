<?php

namespace App\Services\Sollar;

use App\Models\{Lead,PedidoItem};
use Illuminate\Support\Facades\{Crypt,DB};
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class Propostas
{
    public function emitir(object $parceiro, array $dados): string
    {
        $origem=DB::table('sollar_oportunidades as o')->join('leads as l','l.id','=','o.lead_id')
            ->where('o.parceiro_id',$parceiro->id)->where('l.empresa_id',$parceiro->empresa_id)
            ->where('l.uuid',$dados['oportunidade'])->select('o.id','o.pedido_id','l.titulo','l.dados_extras')->first();
        abort_unless($origem,404);
        $existente=DB::table('sollar_propostas')->where('uuid',$dados['chave'])->first();
        if ($existente) {
            abort_unless($existente->oportunidade_id==$origem->id,409);
            return $existente->uuid;
        }
        $email=mb_strtolower(trim($dados['email_cliente']));
        $hash=hash_hmac('sha256',$parceiro->id.'|'.$email,config('app.key'));
        $clientes=DB::table('sollar_clientes')->where('parceiro_id',$parceiro->id)->where('email_hash',$hash);
        $cliente=$clientes->value('id') ?? DB::table('sollar_clientes')->insertGetId([
            'parceiro_id'=>$parceiro->id,'uuid'=>(string)Str::uuid(),'nome'=>$dados['nome_cliente'],'email'=>Crypt::encryptString($email),
            'email_hash'=>$hash,'created_at'=>now(),'updated_at'=>now()]);
        $cadastro=Lead::paraEmpresa($parceiro->empresa_id)->findOrFail($parceiro->lead_id);
        $itens=$origem->pedido_id ? PedidoItem::where('pedido_id',$origem->pedido_id)->get(['descricao','quantidade'])->toArray() : [];
        $conteudo=['integrador'=>$cadastro->empresa_nome ?: $cadastro->nome,'cliente'=>$dados['nome_cliente'],'titulo'=>$origem->titulo,'itens'=>$itens];
        $conteudo['dimensionamento']=json_decode($origem->dados_extras ?? '{}',true)['dimensionamento'] ?? null;
        DB::table('sollar_propostas')->insert(['cliente_id'=>$cliente,'oportunidade_id'=>$origem->id,'uuid'=>$dados['chave'],
            'preco_final'=>$dados['preco_final'],'validade'=>$dados['validade'],'condicoes'=>$dados['condicoes'],
            'conteudo'=>json_encode($conteudo,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
        return $dados['chave'];
    }

    public function pdf(object $parceiro,string $uuid)
    {
        $p=DB::table('sollar_propostas as p')->join('sollar_oportunidades as o','o.id','=','p.oportunidade_id')
            ->where('p.uuid',$uuid)->where('o.parceiro_id',$parceiro->id)->select('p.*')->first();
        abort_unless($p,404);
        return Pdf::loadView('sollar.proposta',['proposta'=>$p,'dados'=>json_decode($p->conteudo,true,512,JSON_THROW_ON_ERROR)])
            ->download('proposta-'.$p->uuid.'.pdf')->header('Cache-Control','private, no-store');
    }
}

<?php

namespace App\Services\Sollar;

use App\Models\{Pedido, PedidoItem, Produto, TabelaPreco};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogoComercial
{
    public function produtos(object $parceiro)
    {
        return Produto::paraEmpresa($parceiro->empresa_id)
            ->join('produto_listas_preco as precos','precos.produto_id','=','produtos.id')
            ->where('precos.tabela_preco_id',$parceiro->tabela_preco_id)
            ->whereIn('precos.tabela_preco_id',TabelaPreco::paraEmpresa($parceiro->empresa_id)->where('ativa',true)->select('id'))
            ->where('produtos.ativo',true)->where('precos.ativo',true)->where('precos.preco','>',0)
            ->select('produtos.id','produtos.sku','produtos.nome','produtos.ncm','precos.preco');
    }

    public function orcamento(object $parceiro, int $vendedor, array $itens): Pedido
    {
        $produtos = $this->produtos($parceiro)->whereIn('produtos.id',array_column($itens,'produto_id'))->sharedLock()->get()->keyBy('id');
        // O ERP reserva números por MAX(numero). Serializa esta reserva com os escritores existentes.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE pedidos IN SHARE ROW EXCLUSIVE MODE');
        }
        $pedido = Pedido::create(['empresa_id'=>$parceiro->empresa_id,'numero'=>'','canal'=>'B2B',
            'vendedor_id'=>$vendedor,'data_pedido'=>now(),'status'=>Pedido::STATUS_ORCAMENTO,'tabela_preco_id'=>$parceiro->tabela_preco_id]);
        $subtotal = '0.00';
        foreach ($itens as $item) {
            $produto = $produtos->get($item['produto_id']);
            if (!$produto || bccomp((string)$produto->preco,(string)$item['preco_esperado'],4)!==0) {
                throw ValidationException::withMessages(['itens'=>'Preço ou disponibilidade alterados. Atualize o catálogo.']);
            }
            $total = bcadd(bcmul((string)$produto->preco, (string)$item['quantidade'], 4), '0.005', 2);
            $subtotal = bcadd($subtotal, $total, 2);
            if (bccomp($subtotal,'9999999999999.99',2)>0) throw ValidationException::withMessages(['itens'=>'O total excede o limite do pedido.']);
            PedidoItem::create(['pedido_id'=>$pedido->id,'produto_id'=>$produto->id,'codigo'=>mb_substr($produto->sku ?? '',0,50),'descricao'=>$produto->nome,
                'ncm'=>$produto->ncm,'quantidade'=>$item['quantidade'],'preco_unitario'=>$produto->preco,'total'=>$total]);
        }
        $pedido->update(['numero'=>$pedido->gerarNumero(),'subtotal'=>$subtotal,'total'=>$subtotal]);
        return $pedido;
    }
}

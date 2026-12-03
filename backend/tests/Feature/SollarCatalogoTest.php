<?php

namespace Tests\Feature;

use App\Models\{Empresa, Lead, Pedido, Produto, ProdutoListaPreco, TabelaPreco, Usuario};
use App\Services\Sollar\CadastroParceiro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SollarCatalogoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preco_confirmado_no_servidor_com_rollback_e_pedido_idempotente(): void
    {
        $empresa = Empresa::create(['razao_social'=>'Empresa solar','cnpj'=>'00000000000666']);
        $usuario = Usuario::create(['empresa_id'=>$empresa->id,'nome'=>'Comercial','email'=>'comercial@example.test','senha'=>bcrypt('teste')]);
        config(['sollar.habilitado'=>true,'sollar.empresa_id'=>$empresa->id,'sollar.responsavel_id'=>$usuario->id]);
        $tabela = TabelaPreco::create(['empresa_id'=>$empresa->id,'nome'=>'Integradores','ativa'=>true]);
        $produto = Produto::create(['empresa_id'=>$empresa->id,'nome'=>'Módulo de teste','sku'=>'FV-001','ativo'=>true]);
        $preco = ProdutoListaPreco::create(['produto_id'=>$produto->id,'tabela_preco_id'=>$tabela->id,'preco'=>'123.4567','ativo'=>true]);
        app(CadastroParceiro::class)->registrar(['nome'=>'Teste','perfil'=>'Revendedor','regiao'=>'SP','telefone'=>'11999999999','documento'=>'11222333000181','email'=>'parceiro@example.test']);
        $parceiros = DB::table('sollar_parceiros')->where('empresa_id',$empresa->id);
        $id = $parceiros->value('id');
        $parceiros->update(['status'=>'aprovado']);
        $token = bin2hex(random_bytes(32));
        DB::table('sollar_acessos')->insert(['parceiro_id'=>$id,'tipo'=>'sessao','digest'=>hash('sha256',$token),'expira_em'=>now()->addHour()]);
        $this->withToken($token)->getJson('/api/v1/b2b/painel')->assertOk()->assertJsonCount(0,'produtos');
        $parceiros->update(['tabela_preco_id'=>$tabela->id]);
        $this->getJson('/api/v1/b2b/painel')->assertOk()->assertJsonCount(1,'produtos')->assertJsonMissingPath('produtos.0.preco_custo');
        $payload = ['titulo'=>'Dois módulos','chave'=>(string)Str::uuid(),'itens'=>[['produto_id'=>$produto->id,'quantidade'=>2,'preco_esperado'=>'123.4567']]];
        $preco->update(['preco'=>'125.4567']);
        $this->postJson('/api/v1/b2b/oportunidades',$payload)->assertUnprocessable();
        $this->assertEquals(0,Pedido::paraEmpresa($empresa->id)->count());
        $payload['itens'][0]['preco_esperado']='125.4567';
        $this->postJson('/api/v1/b2b/oportunidades',$payload)->assertCreated();
        $this->postJson('/api/v1/b2b/oportunidades',$payload)->assertOk();
        $pedido=Pedido::paraEmpresa($empresa->id)->sole();
        $this->assertSame('250.91',$pedido->total);
        $this->assertSame('orcamento',$pedido->status);
        $this->assertSame('250.91',Lead::paraEmpresa($empresa->id)->where('titulo','Dois módulos')->sole()->valor_estimado);
        $this->getJson('/api/v1/b2b/painel')->assertOk()->assertJsonPath('oportunidades.0.numero',$pedido->numero);
    }
}

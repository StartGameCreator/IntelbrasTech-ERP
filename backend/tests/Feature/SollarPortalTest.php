<?php

namespace Tests\Feature;

use App\Models\{Empresa, Lead, Perfil, Usuario};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SollarPortalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_aprovacao_convite_isolamento_revogacao_e_idempotencia(): void
    {
        $empresa = Empresa::create(['razao_social'=>'Empresa de teste','cnpj'=>'00000000000777']);
        $perfil = Perfil::create(['empresa_id'=>$empresa->id,'nome'=>'Admin','admin'=>true]);
        $user = Usuario::create(['empresa_id'=>$empresa->id,'perfil_id'=>$perfil->id,'nome'=>'Admin','email'=>'admin@example.test','senha'=>bcrypt('teste')]);
        config(['sollar.habilitado'=>true,'sollar.empresa_id'=>$empresa->id,'sollar.responsavel_id'=>$user->id]);
        $tokens = []; $parceiros = [];
        foreach (['11222333000181','11144477735'] as $documento) {
            $this->postJson('/api/v1/b2b/parceiros',['nome'=>'Parceiro','email'=>'a@example.test','perfil'=>'Revendedor','regiao'=>'DF','consentimento'=>true,'telefone'=>'61999990000','documento'=>$documento])->assertStatus(202);
            $uuid = DB::table('sollar_parceiros')->where('empresa_id',$empresa->id)->orderByDesc('id')->value('uuid');
            Sanctum::actingAs($user);
            $url = '/api/v1/b2b/parceiros/'.$uuid.'/analise';
            $convite = $this->patchJson($url,['status'=>'aprovado'])->assertOk()->json('convite');
            $tokens[] = $this->postJson('/api/v1/b2b/sessoes',['convite'=>$convite])->assertOk()->json('token');
            $this->postJson('/api/v1/b2b/sessoes',['convite'=>$convite])->assertUnauthorized();
            $parceiros[]=$url;
        }
        $dados=['titulo'=>'Kit solar','chave'=>'19c3b78a-5e40-4dbc-96b8-bc638f93bb36'];
        $dados['dimensionamento']=['consumo_kwh'=>500,'hsp'=>5,'desempenho_pct'=>80];
        $this->withToken($tokens[0])->postJson('/api/v1/b2b/oportunidades',$dados)->assertCreated();
        $this->withToken($tokens[0])->postJson('/api/v1/b2b/oportunidades',$dados)->assertOk();
        $this->withToken($tokens[0])->getJson('/api/v1/b2b/painel')->assertJsonCount(1,'oportunidades');
        $this->withToken($tokens[1])->getJson('/api/v1/b2b/painel')->assertJsonCount(0,'oportunidades');
        $this->assertEquals(1, Lead::paraEmpresa($empresa->id)->where('titulo','Kit solar')->count());
        $lead = Lead::paraEmpresa($empresa->id)->where('titulo','Kit solar')->sole();
        $this->assertNull($lead->dados_extras['dimensionamento']['modulos']);
        $this->assertEqualsWithDelta(4.1068,$lead->dados_extras['dimensionamento']['kwp'],0.001);
        $this->assertEqualsWithDelta(500,$lead->dados_extras['dimensionamento']['mensal_kwh'],0.001);
        $this->assertNull(DB::table('sollar_oportunidades')->where('lead_id',$lead->id)->value('pedido_id'));
        $proposta=['chave'=>(string)\Illuminate\Support\Str::uuid(),'oportunidade'=>$lead->uuid,
            'nome_cliente'=>'Cliente teste','email_cliente'=>'cliente@example.test','preco_final'=>'1000.00',
            'validade'=>now()->addDays(5)->toDateString(),'condicoes'=>'Pagamento à vista.'];
        $this->withToken($tokens[1])->postJson('/api/v1/b2b/propostas',$proposta)->assertNotFound();
        $id=$this->withToken($tokens[0])->postJson('/api/v1/b2b/propostas',$proposta)->assertCreated()->json('uuid');
        $snapshot=json_decode(DB::table('sollar_propostas')->where('uuid',$id)->value('conteudo'),true);
        $this->assertEqualsWithDelta(4.1068,$snapshot['dimensionamento']['kwp'],0.001);
        $this->postJson('/api/v1/b2b/propostas',$proposta)->assertCreated()->assertJsonPath('uuid',$id);
        $this->getJson('/api/v1/b2b/painel')->assertJsonPath('oportunidades.0.documentos.0',$id);
        $url='/api/v1/b2b/propostas/'.$id.'/pdf';
        $response=$this->get($url)->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->withToken($tokens[1])->getJson($url)->assertNotFound();
        $this->patchJson($parceiros[0],['status'=>'suspenso'])->assertOk();
        $this->withToken($tokens[0])->getJson('/api/v1/b2b/painel')->assertUnauthorized();
    }
}

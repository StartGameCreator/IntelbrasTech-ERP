<?php

namespace Tests\Feature;

use App\Models\{Empresa, Lead, Pipeline, Usuario};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SollarCadastroTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cadastro_repetido_cria_um_parceiro_e_preserva_funil_padrao(): void
    {
        $empresa = Empresa::create(['razao_social' => 'Empresa de teste', 'cnpj' => '00000000000999']);
        $user = Usuario::create(['empresa_id' => $empresa->id, 'nome' => 'Teste', 'email' => 'seller@example.test', 'senha' => bcrypt('test')]);
        $padrao = Pipeline::create(['empresa_id' => $empresa->id, 'nome' => 'Comercial', 'ativo' => true]);
        config(['sollar.habilitado' => true, 'sollar.empresa_id' => $empresa->id, 'sollar.responsavel_id' => $user->id]);
        $payload = ['perfil' => 'Integrador solar', 'regiao' => 'GO', 'nome' => 'Parceiro teste',
            'telefone' => '61999999999','documento' => '11222333000181','email' => 'p@example.test','consentimento' => true];
        $this->postJson('/api/v1/b2b/parceiros', $payload)->assertStatus(202);
        $this->postJson('/api/v1/b2b/parceiros', $payload)->assertStatus(202);
        $leads = Lead::paraEmpresa($empresa->id)->where('origem', 'SOLLAR.TECH');
        $this->assertEquals(1, $leads->count());
        $lead = $leads->firstOrFail();
        $this->assertSame('Negócios B2B', $lead->pipeline->nome);
        $this->assertSame('Novo integrador', $lead->etapa->nome);
        $this->assertEquals($user->id, $lead->responsavel_id);
        $this->assertEquals(1, $lead->atividades()->count());
        $this->assertEquals(18, $lead->pipeline->etapas()->count());
        $this->assertEquals([$padrao->id], Pipeline::paraEmpresa($empresa->id)->where('ativo', true)->pluck('id')->all());
        $parceiro = DB::table('sollar_parceiros')->where('lead_id', $lead->id)->sole();
        $this->assertNotSame($payload['documento'], $parceiro->documento);
        $this->assertEquals($parceiro->uuid, $lead->dados_extras['parceiro']);
    }

    public function test_cadastro_invalido_e_canal_privado(): void
    {
        $this->postJson('/api/v1/b2b/parceiros', [])->assertUnprocessable();
        $this->getJson('/api/v1/b2b/crm/canal')->assertUnauthorized();
    }
}

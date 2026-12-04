<?php

namespace App\Http\Controllers\Api\V1\Gestao;

use App\Models\{Usuario,Perfil};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\Rule;

class ColaboradorController
{
    const SETORES = ['central'=>'ERP central','profissionais'=>'Profissionais','solar'=>'Energia solar'];
    const CARGOS = ['Diretor','Gerente','Coordenador','Supervisor','Analista administrativo','Assistente administrativo','Consultor comercial','Vendedor','Atendente','Técnico de campo','Instalador','Engenheiro','Analista financeiro','Analista de compras','Auxiliar de logística','Auditor interno'];

    public function cadastro(Request $r)
    {
        abort_unless($r->user()->governaAcessos(),403);
        return ['cargos'=>self::CARGOS,'setores'=>self::SETORES,'usuarios'=>Usuario::where('empresa_id',$r->user()->empresa_id)
            ->where('id','!=',$r->user()->id)->orderBy('nome')->get(['id','nome','email','cargo','ativo','setores_colaborador'])];
    }

    public function salvar(Request $r)
    {
        $master=$r->user();
        abort_unless($master->governaAcessos(),403);
        $setores=array_keys(self::SETORES);
        $d=$r->validate([
            'id'=>'nullable|integer','nome'=>'required_without:id|string|max:150','email'=>'required_without:id|email|max:150',
            'senha'=>'required_without:id|string|min:12|max:128','cargo'=>['required',Rule::in(self::CARGOS)],
            'principal'=>['required',Rule::in($setores)],'adicionais'=>'present|array:central,profissionais,solar',
            'adicionais.*'=>[Rule::in(['apoio','inspecao'])],'ativo'=>'required|boolean',
        ]);
        unset($d['adicionais'][$d['principal']]);
        return DB::transaction(function () use ($master,$d) {
            if (isset($d['id'])) {
                $u=Usuario::where('empresa_id',$master->empresa_id)->lockForUpdate()->findOrFail($d['id']);
                abort_if($u->id==$master->id,403);
            } else {
                $email=strtolower(trim($d['email']));
                abort_if(Usuario::whereRaw('lower(email) = ?',[$email])->exists(),422,'E-mail já cadastrado. Selecione a conta existente.');
                $perfil=Perfil::firstOrCreate(['empresa_id'=>$master->empresa_id,'nome'=>'Colaborador setorial'],['admin'=>false,'ativo'=>true]);
                $u=new Usuario(['nome'=>$d['nome'],'email'=>$email,'senha'=>Hash::make($d['senha']),'empresa_id'=>$master->empresa_id,'perfil_id'=>$perfil->id]);
            }
            $u->cargo=$d['cargo'];
            $u->setores_colaborador=['principal'=>$d['principal'],'adicionais'=>$d['adicionais']];
            $u->ativo=$d['ativo'];
            $u->save();
            $u->tokens()->delete();
            return response()->json(['id'=>$u->id]);
        });
    }

    public function setor(Request $r, string $setor)
    {
        $u=$r->user();
        $acesso=$u->acessoSetorial($setor);
        abort_unless(isset(self::SETORES[$setor]) && $acesso,403);
        $notas=DB::table('setor_anotacoes as n')->join('usuarios as u','u.id','=','n.usuario_id')
            ->where('n.empresa_id',$u->empresa_id)->where('n.setor',$setor)->orderByDesc('n.id')->limit(50)
            ->get(['n.texto','n.created_at','u.nome']);
        if ($setor==='profissionais') {
            $q=DB::table('ordens_servico')->where('empresa_id',$u->empresa_id);
            $campos=['id','numero as referencia','equipamento_tipo as descricao'];
        } else {
            $q=DB::table('leads')->where('empresa_id',$u->empresa_id);
            $solar=DB::table('sollar_canais')->where('empresa_id',$u->empresa_id)->value('pipeline_id');
            if ($setor==='solar') {
                $solar ? $q->where('pipeline_id',$solar) : $q->whereRaw('1=0');
            } elseif ($solar) {
                $q->where(fn($sub)=>$sub->whereNull('pipeline_id')->orWhere('pipeline_id','!=',$solar));
            }
            $campos=['id','nome as referencia','empresa_nome as descricao'];
        }
        $registros=$q->orderByDesc('id')->paginate(25,$campos);
        return ['acesso'=>$acesso,'total'=>$registros->total(),'registros'=>$registros,'notas'=>$notas];
    }

    public function anotar(Request $r,string $setor)
    {
        $u=$r->user();
        $d=$r->validate(['texto'=>'required|string|max:2000']);
        DB::transaction(function () use ($u,$setor,$d) {
            $u=Usuario::lockForUpdate()->findOrFail($u->id);
            abort_unless($u->ativo && isset(self::SETORES[$setor]) && in_array($u->acessoSetorial($setor),['principal','apoio'],true),403);
            DB::table('setor_anotacoes')->insert(['empresa_id'=>$u->empresa_id,'setor'=>$setor,'usuario_id'=>$u->id,'texto'=>$d['texto'],'created_at'=>now()]);
        });
        return response()->noContent();
    }
}

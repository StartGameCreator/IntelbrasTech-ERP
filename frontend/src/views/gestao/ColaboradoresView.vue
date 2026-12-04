<template>
<main class="equipe">
  <h1>{{ master ? 'Cadastro de colaboradores' : 'Meus setores' }}</h1>
  <form v-if="master && lista" class="card" @submit.prevent="salvar">
    <label>Colaborador<select v-model="selecionado" @change="selecionar"><option value="">Novo colaborador</option><option v-for="u in lista.usuarios" :key="u.id" :value="u.id">{{u.nome}} · {{u.email}}</option></select></label>
    <template v-if="!selecionado"><label>Nome<input v-model.trim="form.nome" required maxlength="150"></label><label>E-mail<input v-model.trim="form.email" type="email" required></label><label>Senha inicial<input v-model="form.senha" type="password" autocomplete="new-password" minlength="12" required></label></template>
    <label>Cargo<select required v-model="form.cargo"><option disabled value="">Selecione</option><option v-for="c in lista.cargos" :key="c">{{c}}</option></select></label>
    <label>Setor principal<select required v-model="form.principal"><option disabled value="">Selecione</option><option v-for="(nome,s) in nomes" :key="s" :value="s">{{nome}}</option></select></label>
    <fieldset><legend>Acessos adicionais</legend><p>Inspeção permite consultar o setor. Apoio também permite registrar acompanhamentos.</p>
    <label v-for="s in outros" :key="s">{{nomes[s]}}<select v-model="form.adicionais[s]"><option value="">Sem acesso</option><option value="inspecao">Inspeção</option><option value="apoio">Apoio</option></select></label></fieldset>
    <label><input type="checkbox" v-model="form.ativo"> Conta ativa</label>
    <p v-if="selecionado">Ao salvar, as sessões atuais serão encerradas. A conta passará a usar os setores selecionados.</p>
    <button class="btn-primary" :disabled="ocupado">Salvar colaborador e acessos</button>
  </form>
  <section v-if="visiveis.length" class="card"><label>Consultar setor<select v-model="setor" @change="consultar"><option v-for="s in visiveis" :key="s" :value="s">{{nomes[s]}}</option></select></label>
  <template v-if="painel"><h2>{{nomes[setor]}}</h2><p>{{painel.total}} {{setor==='profissionais'?'ordens de serviço':'leads'}} · {{modos[painel.acesso]}}</p>
  <ul><li v-for="r in painel.registros.data" :key="r.id">{{r.referencia}} <span v-if="r.descricao">· {{r.descricao}}</span></li></ul>
  <div v-if="painel.registros.last_page>1"><button :disabled="painel.registros.current_page===1" @click="executar(()=>carregarSetor(painel.registros.current_page-1))">Anterior</button> <button :disabled="painel.registros.current_page===painel.registros.last_page" @click="executar(()=>carregarSetor(painel.registros.current_page+1))">Próxima</button></div>
  <h3>Acompanhamentos</h3><p v-if="!painel.notas.length">Nenhum acompanhamento registrado.</p><article v-for="(n,i) in painel.notas" :key="i"><strong>{{n.nome}}</strong> · {{n.created_at}}<p>{{n.texto}}</p></article>
  <form v-if="painel.acesso!=='inspecao'" @submit.prevent="anotar"><label>Registrar acompanhamento<textarea v-model.trim="texto" required maxlength="2000"></textarea></label><button :disabled="ocupado" class="btn-primary">Registrar</button></form></template></section>
  <p role="status">{{aviso}}</p>
</main></template>
<script setup>
import {computed,onMounted,ref} from 'vue'
import api from '@/services/api'
import {useAuthStore} from '@/stores/auth'
const auth=useAuthStore(), master=computed(()=>auth.usuario?.governa_acessos)
const nomes={central:'ERP central · intelbrastech.com.br',profissionais:'Profissionais · intelbras.tech',solar:'Energia solar · sollar.tech'}
const modos={principal:'Setor principal',apoio:'Apoio',inspecao:'Inspeção'}
const vazio=()=>({nome:'',email:'',senha:'',cargo:'',principal:'',adicionais:{central:'',profissionais:'',solar:''},ativo:true})
const lista=ref(null),form=ref(vazio()),selecionado=ref(''),aviso=ref(''),ocupado=ref(false),setor=ref(''),painel=ref(null),texto=ref('')
const outros=computed(()=>Object.keys(nomes).filter(s=>s!==form.value.principal))
const visiveis=computed(()=>{const v=auth.usuario?.setores_colaborador;return master.value?Object.keys(nomes):v?[v.principal,...Object.keys(v.adicionais||{})]:[]})
function selecionar(){const u=lista.value?.usuarios.find(u=>u.id===selecionado.value);form.value=vazio();if(u){form.value.cargo=lista.value.cargos.includes(u.cargo)?u.cargo:'';form.value.ativo=u.ativo;form.value.principal=u.setores_colaborador?.principal||'';Object.assign(form.value.adicionais,u.setores_colaborador?.adicionais)}}
async function executar(fn){ocupado.value=true;aviso.value='';try{await fn()}catch(e){aviso.value=Object.values(e.response?.data?.errors||{}).flat()[0]||e.response?.data?.message||'Falha ao comunicar com o ERP.'}finally{ocupado.value=false}}
async function recarregar(){lista.value=(await api.get('/equipe/colaboradores')).data}
async function carregarSetor(page=1){const atual=setor.value;painel.value=null;texto.value='';if(atual){const {data}=await api.get('/equipe/setores/'+atual,{params:{page}});if(atual===setor.value)painel.value=data}}
function consultar(){return executar(carregarSetor)}
function salvar(){return executar(async()=>{const f=form.value;const adicionais=Object.fromEntries(Object.entries(f.adicionais).filter(([s,v])=>s!==f.principal&&v));const dados={cargo:f.cargo,principal:f.principal,adicionais,ativo:f.ativo,...(selecionado.value?{id:selecionado.value}:{nome:f.nome,email:f.email,senha:f.senha})};const {data}=await api.put('/equipe/colaboradores',dados);form.value.senha='';await recarregar();selecionado.value=data.id;selecionar();aviso.value='Acessos salvos.'})}
function anotar(){return executar(async()=>{await api.post('/equipe/setores/'+setor.value+'/anotacoes',{texto:texto.value});await carregarSetor()})}
onMounted(()=>executar(async()=>{if(master.value)await recarregar();setor.value=visiveis.value[0]||'';await carregarSetor()}))
</script>
<style scoped>
.equipe{max-width:800px;margin:auto;display:grid;gap:1rem}.card,fieldset,form{display:grid;gap:.75rem}.card{padding:1.25rem}label{display:grid;gap:.3rem}select,input:not([type=checkbox]),textarea{padding:.55rem;background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border);border-radius:6px}fieldset{padding:.75rem;border:1px solid var(--border)}article{padding:.5rem;border-bottom:1px solid var(--border)}label:has(input[type=checkbox]){display:flex;align-items:center;gap:.5rem}
</style>

<template>
  <section v-if="auth.usuario?.admin || auth.usuario?.perfil?.admin" class="card p-4">
    <h4>Análise do parceiro SOLLAR.TECH</h4>
    <p>Confira a identidade do responsável antes de liberar o convite de acesso.</p>
    <select v-model="status" class="input" aria-label="Decisão cadastral">
      <option value="em_analise">Em análise cadastral</option><option value="documentacao_pendente">Documentação pendente</option>
      <option value="aprovado">Aprovado · emitir convite</option><option value="reprovado">Reprovado</option><option value="suspenso">Suspenso</option>
    </select>
    <label v-if="status==='aprovado'">Tabela de preços do parceiro
      <select v-model="tabela" class="input">
        <option value="">Manter condição atual</option>
        <option value="nenhuma">Sem acesso a preços</option>
        <option v-for="item in tabelas" :key="item.id" :value="item.id">{{ item.nome }}</option>
      </select>
    </label>
    <button type="button" class="btn-secondary" :disabled="ocupado" @click="salvar">Registrar decisão</button>
    <p role="status">{{ aviso }}</p>
    <label v-if="convite">Convite de uso único · entregar ao responsável verificado em até 30 minutos<input class="input" readonly :value="convite" @focus="$event.target.select()"/></label>
  </section>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
const props=defineProps({ parceiro: { type:String, required:true } })
const emit=defineEmits(['atualizado'])
const auth=useAuthStore()
const tabelas=ref([]), tabela=ref('')
onMounted(async ()=>{
 if(!auth.usuario?.admin && !auth.usuario?.perfil?.admin) return
 try {
   let page=1
   while(page){
     const {data}=await api.get('/tabelas-preco',{params:{ativa:1,per_page:200,page}})
     tabelas.value.push(...data.data)
     page=data.current_page<data.last_page ? page+1 : 0
   }
 }catch{aviso.value='Não foi possível carregar as tabelas de preços.'}
})
const status=ref('em_analise'), aviso=ref(''), convite=ref(''), ocupado=ref(false)
async function salvar(){
 ocupado.value=true;convite.value='';aviso.value=''
 try{
  const condicao=status.value==='aprovado' && tabela.value!=='' ? { tabela_preco_id:tabela.value==='nenhuma'?null:tabela.value } : {}
  const {data}=await api.patch('/b2b/parceiros/'+props.parceiro+'/analise',{status:status.value,...condicao})
  convite.value=data.convite||'';aviso.value='Decisão registrada.';emit('atualizado')
 }catch(e){aviso.value=e.response?.data?.message||'Falha ao registrar a análise.'}
 finally{ocupado.value=false}
}
</script>

<template>
  <a v-if="url" :href="url" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm" @click.stop>
    Conversar no WhatsApp
  </a>
  <button v-else type="button" class="btn-secondary btn-sm" @click.stop="$emit('editar')">
    {{ lead.telefone ? 'Revisar telefone' : 'Adicionar WhatsApp' }}
  </button>
</template>

<script setup>
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({ lead: { type: Object, required: true } })
defineEmits(['editar'])
const auth = useAuthStore()

const url = computed(() => {
  const lead = props.lead
  const raw = String(lead.telefone || '').trim()
  if (!/^[+\d\s().-]+$/.test(raw)) return ''
  let numero = raw.replace(/\D/g, '')
  if (raw.startsWith('+') || raw.startsWith('00')) {
    numero = numero.replace(/^00/, '')
    if (!/^[1-9]\d{7,14}$/.test(numero)) return ''
  } else {
    numero = numero.replace(/^0/, '')
    if (/^[1-9]\d{9,10}$/.test(numero)) numero = '55' + numero
    else if (!/^55[1-9]\d{9,10}$/.test(numero)) return ''
  }
  const nome = lead.nome?.trim().split(/\s+/)[0]
  const empresa = auth.empresa?.nome_fantasia || auth.empresa?.razao_social || 'IntelbrasTech'
  const assunto = lead.titulo?.trim()
  const mensagem = [
    nome ? `Olá, ${nome}!` : 'Olá!',
    `Boas-vindas! Aqui é a equipe da ${empresa}.`,
    assunto ? `Estamos entrando em contato sobre ${assunto}.` : 'Estamos entrando em contato para iniciar seu atendimento.',
    'Podemos conversar por aqui?'
  ].join(' ')
  return `https://wa.me/${numero}?text=${encodeURIComponent(mensagem)}`
})
</script>

<style scoped>
@media (pointer: coarse) {
  .btn-sm { min-height: 44px; }
}
</style>

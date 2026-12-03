import {useEffect,useState,type FormEvent} from 'react'

import Dimensionador from './Dimensionador'
import Proposta from './Proposta'
import Catalogo, {type Produto} from './Catalogo'

let sessaoEmMemoria = ''
type Oportunidade={dimensionamento?:{kwp:number;mensal_kwh:number}|null;documentos:string[];uuid:string;titulo:string;etapa:string;numero:string|null;status_pedido:string|null;codigo_rastreio:string|null}
type Painel={perfil:string;regiao:string;oportunidades:Oportunidade[];produtos:Produto[]}
const base=(import.meta.env.VITE_B2B_API||'/api/v1/b2b').replace(/\/$/,'')
async function chamada(path:string,token:string,body?:object){
 const r=await fetch(base+path,{method:body?'POST':'GET',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json'}:{}),...(token?{Authorization:'Bearer '+token}:{})},body:body?JSON.stringify(body):undefined})
 const dados=await r.json().catch(()=>({}))
 if(!r.ok)throw Error(String(Object.values(dados.errors||{}).flat()[0]||dados.message||'Serviço indisponível.'))
 return dados
}
export default function Portal(){
 const [token,autenticar]=useState(sessaoEmMemoria),[painel,exibir]=useState<Painel|null>(null),[aviso,informar]=useState(''),[ocupado,esperar]=useState(false)
 const [chave,novaChave]=useState(()=>crypto.randomUUID())
 useEffect(()=>{if(!token)return;let ativo=true;chamada('/painel',token).then(d=>{if(ativo)exibir(d)}).catch(e=>{if(ativo)informar(e.message)});return()=>{ativo=false}},[token])
 async function agir(e:FormEvent<HTMLFormElement>){e.preventDefault();const f=e.currentTarget;const dados=Object.fromEntries(new FormData(f));esperar(true);informar('')
 try{if(!token){const r=await chamada('/sessoes','',dados);sessaoEmMemoria=r.token;autenticar(r.token)}else{await chamada('/oportunidades',token,{...dados,chave});exibir(await chamada('/painel',token));novaChave(crypto.randomUUID());informar('Solicitação enviada à equipe comercial.')}f.reset()}catch(e){informar((e as Error).message)}finally{esperar(false)}}
 async function sair(){try{await chamada('/sessoes/encerrar',token,{})}catch(e){informar((e as Error).message);return}sessaoEmMemoria='';autenticar('');exibir(null);informar('')}
 return <section><h1>Portal do parceiro</h1>{!token?<><p>Use o convite de acesso entregue pela equipe comercial após a aprovação do cadastro.</p><form onSubmit={agir}><label>Convite de acesso<input name="convite" type="password" required minLength={64} maxLength={64} autoComplete="off"/></label><button disabled={ocupado}>Acessar portal</button></form></>:<><button onClick={sair}>Encerrar sessão</button>{painel?<><p>{painel.perfil} · {painel.regiao}</p><Dimensionador salvar={async(titulo,dimensionamento,chave)=>{await chamada('/oportunidades',token,{titulo,dimensionamento,chave});exibir(await chamada('/painel',token))}}/>{painel.produtos.length>0&&<Catalogo produtos={painel.produtos} atualizar={async()=>exibir(await chamada('/painel',token))} enviar={async(itens,chave)=>{await chamada('/oportunidades',token,{titulo:'Orçamento de equipamentos',itens,chave});exibir(await chamada('/painel',token))}}/>}<h2>Projetos e solicitações de orçamento ({painel.oportunidades.length})</h2>{painel.oportunidades.map(o=><article key={o.uuid}><strong>{o.titulo}</strong><p>{o.etapa}</p>{o.dimensionamento&&<p>{o.dimensionamento.kwp.toLocaleString('pt-BR',{maximumFractionDigits:2})} kWp · {o.dimensionamento.mensal_kwh.toLocaleString('pt-BR',{maximumFractionDigits:1})} kWh/mês estimados</p>}{o.numero&&<p>Pedido {o.numero} · {o.status_pedido}</p>}{o.codigo_rastreio&&<p>Rastreio {o.codigo_rastreio}</p>}<Proposta oportunidade={o.uuid} token={token} documentos={o.documentos} atualizar={async()=>exibir(await chamada('/painel',token))}/></article>)}<form onSubmit={agir}><label>Assunto do orçamento<input name="titulo" required maxLength={180}/></label><label>Valor estimado (R$, opcional)<input type="number" name="valor_estimado" min="0" step=".01"/></label><button disabled={ocupado}>Solicitar orçamento</button></form></>:<p aria-live="polite">Carregando painel…</p>}</>}<p role="status">{aviso}</p></section>
}

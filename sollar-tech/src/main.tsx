import {useEffect,useState,type FormEvent} from 'react'
import {createRoot} from 'react-dom/client'
import {Sun, PanelsTopLeft, BatteryCharging, PlugZap, Menu, Moon, Calculator, Users, LayoutDashboard} from 'lucide-react'
import Dimensionador from './Dimensionador'
import Portal from './Portal'
import './style.css'

const api=(import.meta.env.VITE_B2B_API || '/api/v1/b2b').replace(/\/$/,'')
const perfis=['Integrador solar','Instalador fotovoltaico','Revendedor','Engenheiro','Eletricista','Vendedor autônomo','Representante comercial','Empresa de engenharia','Distribuidor parceiro']

async function enviar(path:string,body:unknown){
 const r=await fetch(api+path,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify(body)})
 if(!r.ok){const e=await r.json().catch(()=>({}));throw Error(String(Object.values(e.errors||{}).flat()[0]||e.message||'Serviço indisponível. Tente novamente.'))}
 return r.json()
}
function Cadastro(){
 const [aviso,set]=useState(''),[ocupado,busy]=useState(false)
 async function cadastrar(e:FormEvent<HTMLFormElement>){e.preventDefault();const form=e.currentTarget;const dados=Object.fromEntries(new FormData(form));busy(true);set('')
 try{const r=await enviar('/parceiros',{...dados,consentimento:true,campanha:new URLSearchParams(location.search).get('utm_campaign')});set(r.message);form.reset()}catch(e){set((e as Error).message)}finally{busy(false)}}
 return <section><h1>Cadastro de parceiro</h1><p>Envie seus dados à equipe comercial da IntelbrasTech para análise.</p><form onSubmit={cadastrar}><label>Perfil profissional<select name="perfil">{perfis.map(p=><option key={p}>{p}</option>)}</select></label>{[['nome','Nome do responsável','text',180],['empresa_nome','Nome fantasia (opcional)','text',180],['documento','CPF ou CNPJ','text',18],['telefone','WhatsApp com DDD','tel',20],['email','E-mail profissional','email',150],['regiao','Região de atuação','text',120]].map(([k,l,t,max])=><label key={k}>{l}<input required={k!=='empresa_nome'} name={String(k)} type={String(t)} maxLength={Number(max)}/></label>)}<label className="check"><input required type="checkbox"/> Autorizo a IntelbrasTech a usar os dados informados para analisar meu cadastro e entrar em contato sobre a parceria SOLLAR.TECH.</label><button disabled={ocupado}>{ocupado?'Enviando…':'Solicitar análise'}</button></form><p role="status">{aviso}</p></section>
}
function Inicio(){return <><section className="hero"><Sun size={48}/><h1>Dimensione seu projeto solar.</h1><p>Estime a potência para o consumo do cliente. Como parceiro, você pode registrar o projeto e preparar a proposta comercial.</p><a className="cta" href="#dimensionar">Dimensionar projeto</a> <a href="#cadastro">Quero ser parceiro</a></section><h2>Soluções fotovoltaicas</h2><div className="cards">{[[PanelsTopLeft,'Geração solar','Módulos, inversores e estruturas para projetos fotovoltaicos.'],[BatteryCharging,'Armazenamento','Baterias e sistemas híbridos para ampliar a autonomia.'],[PlugZap,'Mobilidade elétrica','Carregadores e acessórios para pontos de recarga.']].map(([I,t,d])=>{const Icon=I as typeof Sun;return <article key={String(t)}><Icon/><h3>{String(t)}</h3><p>{String(d)}</p></article>})}</div></>}
function App(){
 const [page,set]=useState(location.hash.slice(1)||'inicio'),[menu,toggle]=useState(false),[dark,theme]=useState(localStorage.getItem('sollar-theme')==='dark')
 useEffect(()=>{const go=()=>{set(location.hash.slice(1)||'inicio');toggle(false);window.scrollTo(0,0)};addEventListener('hashchange',go);return()=>removeEventListener('hashchange',go)},[])
 useEffect(()=>{document.documentElement.dataset.theme=dark?'dark':'light';localStorage.setItem('sollar-theme',dark?'dark':'light')},[dark])
 return <><header><a className="brand" href="#inicio"><Sun/> SOLLAR.TECH</a><div><button aria-label="Alternar tema" onClick={()=>theme(!dark)}><Moon/></button><button aria-label="Menu" aria-expanded={menu} onClick={()=>toggle(!menu)}><Menu/></button></div></header><div className={'shell '+(menu?'expanded':'')}><nav aria-label="Navegação">{[[LayoutDashboard,'inicio','Visão geral'],[Calculator,'dimensionar','Dimensionador'],[Users,'cadastro','Cadastro de parceiro'],[PanelsTopLeft,'portal','Portal do parceiro']].map(([I,k,t])=>{const Icon=I as typeof Sun;return <a key={String(k)} href={'#'+k} aria-current={page===k?'page':undefined}><Icon/>{String(t)}</a>})}</nav><main>{page==='portal'?<Portal/>:page==='cadastro'?<Cadastro/>:page==='dimensionar'?<Dimensionador/>:<Inicio/>}<footer>SOLLAR.TECH · Operação comercial da IntelbrasTech</footer></main></div></>
}
createRoot(document.getElementById('root')!).render(<App/>)

import {useState,useEffect,type FormEvent} from 'react'
import {dimensionar} from './dimensionar.mjs'

type Entrada={consumo_kwh:number;hsp:number;desempenho_pct:number;modulo_w:number|null}
type Projeto={titulo:string;entrada:Entrada;chave:string}
let projetoParaPortal:Projeto|null=null
type Salvar=(titulo:string,projeto:Entrada,chave:string)=>Promise<void>
const numero=(n:number)=>n.toLocaleString('pt-BR',{maximumFractionDigits:2})

export default function Dimensionador({salvar}:{salvar?:Salvar}){
 const [projeto,definir]=useState<Projeto|null>(()=>salvar?projetoParaPortal:null)
 useEffect(()=>{if(salvar && projetoParaPortal===projeto)projetoParaPortal=null},[salvar,projeto])
 const inicial=projeto?.entrada
 const [historico,usarHistorico]=useState(false)
 const [meses,alterarMeses]=useState<string[]>(Array(12).fill(''))
 const completo=meses.every(m=>m.trim()!=='' && Number.isFinite(Number(m)) && Number(m)>=0)
 const media=completo?meses.reduce((s,m)=>s+Number(m),0)/12:0
 const [aviso,informar]=useState(''),[ocupado,esperar]=useState(false),[enviado,confirmar]=useState(false)
 function calcular(e:FormEvent<HTMLFormElement>){
   e.preventDefault()
   const f=new FormData(e.currentTarget)
   if(historico && (!completo || media<.01)){informar('Informe os doze consumos com uma média positiva.');return}
   definir({titulo:String(f.get('titulo')||'Projeto solar').trim() || 'Projeto solar',chave:crypto.randomUUID(),entrada:{
     consumo_kwh:historico?media:Number(f.get('consumo')),hsp:Number(f.get('hsp')),desempenho_pct:Number(f.get('desempenho')),
     modulo_w:f.get('modulo')?Number(f.get('modulo')):null
   }})
 }
 async function enviar(){
   if(!projeto||!salvar||ocupado||enviado)return
   esperar(true)
   try{await salvar(projeto.titulo,projeto.entrada,projeto.chave);projetoParaPortal=null;confirmar(true);informar('Projeto registrado em Negócios B2B.')}
   catch(e){informar((e as Error).message)}finally{esperar(false)}
 }
 const entrada=projeto?.entrada
 const r=entrada?dimensionar(entrada.consumo_kwh,entrada.hsp,entrada.desempenho_pct/100,entrada.modulo_w):null
 return <section><h2>Dimensionar projeto solar</h2><p>Estime a potência de um projeto conectado à rede pelas condições do local e pelo consumo que deseja atender.</p>
 <form onSubmit={calcular} onChange={()=>{projetoParaPortal=null;definir(null);informar('');confirmar(false)}}>
 <label>Nome do projeto<input name="titulo" defaultValue={projeto?.titulo} required={!!salvar} maxLength={180} placeholder="Ex.: Residência em Campinas"/></label>
 <label>Base de consumo<select value={historico?'faturas':'media'} onChange={e=>usarHistorico(e.target.value==='faturas')}><option value="media">Média mensal conhecida</option><option value="faturas">Histórico de 12 meses</option></select></label>
 {historico?<fieldset className="faturas"><legend>Consumo das faturas (kWh)</legend><div>{['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'].map((mes,i)=><label key={mes}>{mes}<input required type="number" min="0" max="1000000000" step="any" value={meses[i]} onChange={e=>alterarMeses(meses.map((v,j)=>j===i?e.target.value:v))}/></label>)}</div>{completo&&<p>Média de {numero(media)} kWh/mês · menor consumo {numero(Math.min(...meses.map(Number)))} kWh · maior consumo {numero(Math.max(...meses.map(Number)))} kWh</p>}</fieldset>:<label>Consumo médio mensal a atender (kWh)<input name="consumo" defaultValue={inicial?.consumo_kwh} type="number" min=".01" max="1000000000" step="any" required/></label>}
 <label>Horas de sol pleno por dia no local<input name="hsp" defaultValue={inicial?.hsp} type="number" min=".01" max="24" step="any" required/></label>
 <label>Desempenho estimado do sistema (%)<input name="desempenho" defaultValue={inicial?.desempenho_pct} type="number" min=".01" max="100" step="any" required/></label>
 <label>Potência de referência por módulo (W, opcional)<input name="modulo" defaultValue={inicial?.modulo_w??''} type="number" min="1" max="100000" step="1"/></label>
 <button disabled={ocupado}>Calcular potência</button></form>
 {r&&<article aria-live="polite"><h3>{numero(r.kwp)} kWp</h3>{r.quantidade!==null&&<p>{r.quantidade} módulos de referência</p>}<p>Geração estimada de {numero(r.mensal)} kWh/mês e {numero(r.anual)} kWh/ano.</p><p>Pré-dimensionamento energético. A configuração elétrica depende de validação profissional.</p>
 {salvar?<button disabled={ocupado||enviado} onClick={enviar}>Salvar projeto no CRM</button>:<a href="#portal" className="cta" onClick={()=>{projetoParaPortal=projeto}}>Continuar no portal com este projeto</a>}</article>}
 <p role="status">{aviso}</p></section>
}

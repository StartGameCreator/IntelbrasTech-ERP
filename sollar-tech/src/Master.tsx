import {useEffect,useState,type FormEvent} from 'react'

type Parceiro = {uuid:string;nome:string;perfil:string;status:string}
type Painel = {nome:string;parceiros:{data:Parceiro[];current_page:number;last_page:number;total:number}}
const base = (import.meta.env.VITE_B2B_API || '/api/v1/b2b').replace(/\/$/,'') + '/master'

async function requisitar(path:string, body?:object) {
 const r = await fetch(base+path,{method:body?'POST':'GET',credentials:'same-origin',cache:'no-store',
  headers:{Accept:'application/json',...(body?{'Content-Type':'application/json'}:{})},body:body?JSON.stringify(body):undefined})
 if(r.status===401) throw new Error(body?'E-mail ou senha inválidos ou sessão expirada.':'Sessão encerrada.')
 if(!r.ok) throw new Error(r.status===429?'Muitas tentativas. Aguarde um minuto.':'Não foi possível concluir a solicitação.')
 return r.json()
}

export default function Master(){
 const [painel,mostrar]=useState<Painel|null>(null),[aviso,avisar]=useState(''),[ocupado,ocupar]=useState(true)
 const [convite,convidar]=useState('')
 async function carregar(page=1){mostrar(await requisitar('/painel?page='+page))}
 useEffect(()=>{let ativo=true;requisitar('/painel').then(p=>{if(ativo)mostrar(p)}).catch(e=>{if(ativo&&e.message!=='Sessão encerrada.')avisar(e.message)}).finally(()=>{if(ativo)ocupar(false)});return()=>{ativo=false}},[])
 async function executar(acao:()=>Promise<void>){ocupar(true);avisar('');try{await acao()}catch(e){avisar((e as Error).message)}finally{ocupar(false)}}
 function entrar(e:FormEvent<HTMLFormElement>){e.preventDefault();const dados=Object.fromEntries(new FormData(e.currentTarget));void executar(async()=>{await requisitar('/login',dados);await carregar()})}
 return <section><h1>{painel?'Administração SOLLAR.TECH':'Entrar na SOLLAR.TECH'}</h1>{painel?<><p>{painel.nome} · Administrador master</p><button disabled={ocupado} onClick={()=>executar(async()=>{await requisitar('/sair',{});mostrar(null);convidar('')})}>Sair</button>
 <h2>Cadastros de parceiros ({painel.parceiros.total})</h2>{!painel.parceiros.total&&<p>Os novos cadastros aparecerão aqui para análise.</p>}
 {painel.parceiros.data.map(p=><article key={p.uuid}><h3>{p.nome}</h3><p>{p.perfil} · {p.status.replaceAll('_',' ')}</p>{['em_analise','documentacao_pendente'].includes(p.status)&&<button disabled={ocupado} onClick={()=>executar(async()=>{convidar('');const r=await requisitar('/parceiros/'+p.uuid,{status:'aprovado'});convidar(r.convite);await carregar(painel.parceiros.current_page)})}>Aprovar e gerar convite</button>}</article>)}
 {convite&&<label>Convite do parceiro · válido por 30 minutos<input readOnly value={convite} onFocus={e=>e.target.select()}/></label>}
 {painel.parceiros.last_page>1&&<div>{[-1,1].map(d=><button key={d} disabled={ocupado||painel.parceiros.current_page+d<1||painel.parceiros.current_page+d>painel.parceiros.last_page} onClick={()=>executar(()=>carregar(painel.parceiros.current_page+d))}>{d<0?'Anterior':'Próxima'}</button>)}</div>}</>:<>
 <p>Acesso administrativo com sua conta IntelbrasTech.</p><p><a className="inline-link" href="https://intelbrastech.com.br/colaboradores">Acesso de colaboradores pelo ERP central</a></p><form onSubmit={entrar}><label>E-mail<input name="email" type="email" autoComplete="username" required/></label><label>Senha<input name="senha" type="password" autoComplete="current-password" required/></label><button disabled={ocupado}>Entrar como administrador</button></form>
 <p>Recebeu um convite de parceiro? <a className="inline-link" href="#portal">Acessar com convite</a></p></>}<p role="status">{aviso}</p></section>
}

import {useState, type FormEvent} from 'react'

type Props = {token:string; oportunidade:string; documentos:string[]; atualizar:()=>Promise<void>}
export default function Proposta({token,oportunidade,documentos,atualizar}:Props){
 const [aberta,abrir]=useState(false),[aviso,informar]=useState(''),[ocupado,esperar]=useState(false)
 const [chave,renovar]=useState(()=>crypto.randomUUID())
 const base=(import.meta.env.VITE_B2B_API||'/api/v1/b2b').replace(/\/$/,'')
 const headers={Authorization:'Bearer '+token,Accept:'application/json'}
 async function baixar(uuid:string){
   try{
     const r=await fetch(base+'/propostas/'+uuid+'/pdf',{headers})
     if(!r.ok)throw Error('Não foi possível baixar a proposta.')
     const url=URL.createObjectURL(await r.blob())
     const link=document.createElement('a');link.href=url;link.download='proposta-'+uuid+'.pdf';link.click()
     setTimeout(()=>URL.revokeObjectURL(url),30000)
   }catch(e){informar((e as Error).message)}
 }
 async function salvar(e:FormEvent<HTMLFormElement>){
   e.preventDefault();const f=e.currentTarget;esperar(true);informar('')
   try{
     const r=await fetch(base+'/propostas',{method:'POST',headers:{...headers,'Content-Type':'application/json'},body:JSON.stringify({...Object.fromEntries(new FormData(f)),chave,oportunidade})})
     const d=await r.json()
     if(!r.ok)throw Error(String(Object.values(d.errors||{}).flat()[0]||d.message||'Falha ao gerar proposta.'))
     await atualizar();await baixar(d.uuid);renovar(crypto.randomUUID());abrir(false)
   }catch(e){informar((e as Error).message)}finally{esperar(false)}
 }
 return <><button onClick={()=>abrir(!aberta)} aria-expanded={aberta}>Preparar proposta ao cliente</button>
 {documentos.map((id,i)=><button key={id} onClick={()=>baixar(id)}>Baixar proposta {i+1}</button>)}
 {aberta&&<form onSubmit={salvar}><label>Nome do cliente<input name="nome_cliente" required maxLength={180}/></label><label>E-mail do cliente<input type="email" name="email_cliente" required maxLength={150}/></label><label>Preço de venda ao cliente (R$)<input type="number" name="preco_final" min=".01" step=".01" required/></label><label>Válida até<input name="validade" type="date" required/></label><label>Condições comerciais<textarea name="condicoes" required maxLength={500}/></label><button disabled={ocupado}>Gerar proposta em PDF</button></form>}
 <p role="status">{aviso}</p></>
}

import {useState} from 'react'

export type Produto = {id:number; nome:string; sku:string|null; preco:string|number}
type Item = {produto_id:number; quantidade:number; preco_esperado:string}
type Props = {produtos:Produto[]; enviar:(itens:Item[],chave:string)=>Promise<void>; atualizar:()=>Promise<void>}
const moeda=(n:number)=>n.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})

export default function Catalogo({produtos,enviar,atualizar}:Props){
 const [busca,filtrar]=useState('')
 const [carrinho,alterar]=useState<Record<number,Item>>({})
 const [chave,reidentificar]=useState(()=>crypto.randomUUID())
 const [aviso,informar]=useState('')
 const [ocupado,esperar]=useState(false)
 const itens=Object.values(carrinho)
 function quantidade(p:Produto,quantidade:number){
   if(!Number.isInteger(quantidade)||quantidade<0||quantidade>99999)return
   const novo={...carrinho}
   if(quantidade)novo[p.id]={produto_id:p.id,preco_esperado:String(p.preco),quantidade}
   else delete novo[p.id]
   alterar(novo);reidentificar(crypto.randomUUID());informar('')
 }
 async function solicitar(){
   if(ocupado||!itens.length)return
   esperar(true)
   try{await enviar(itens,chave);alterar({});reidentificar(crypto.randomUUID());informar('Orçamento registrado no ERP.')}
   catch(e){informar((e as Error).message)}
   finally{esperar(false)}
 }
 async function revisar(){
   esperar(true)
   try{await atualizar();alterar({});reidentificar(crypto.randomUUID());informar('Preços atualizados. Selecione os itens para uma nova cotação.')}
   catch(e){informar((e as Error).message)}
   finally{esperar(false)}
 }
 const visiveis=produtos.filter(p=>(p.nome+' '+(p.sku??'')).toLocaleLowerCase().includes(busca.toLocaleLowerCase()))
 return <section><h2>Catálogo do parceiro</h2>
 <label>Buscar por nome ou SKU<input type="search" value={busca} onChange={e=>filtrar(e.target.value)}/></label>
 {!produtos.length&&<p>Nenhum equipamento disponível na sua tabela comercial.</p>}
 <div className="cards">{visiveis.map(p=><article key={p.id}><h3>{p.nome}</h3><small>{p.sku}</small><p>{moeda(Number(p.preco))}</p>
 <label>Quantidade<input disabled={ocupado} type="number" min="0" max="99999" step="1" value={carrinho[p.id]?.quantidade??0} onChange={e=>quantidade(p,Number(e.target.value))}/></label></article>)}</div>
 {itens.length>0&&<article><h3>Carrinho</h3><p>{itens.length} produto(s) · Subtotal {moeda(itens.reduce((s,i)=>s+Math.round(Number(i.preco_esperado)*i.quantidade*100)/100,0))}</p><button disabled={ocupado} onClick={solicitar}>Solicitar orçamento dos itens</button></article>}
 <button disabled={ocupado} onClick={revisar}>Atualizar catálogo</button><p role="status">{aviso}</p></section>
}

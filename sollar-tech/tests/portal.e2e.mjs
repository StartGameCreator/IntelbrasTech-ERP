import assert from 'node:assert/strict'
import fs from 'node:fs'
import path from 'node:path'
import { createRequire } from 'node:module'
const require=createRequire(import.meta.url)
const {chromium,devices}=require(process.env.PLAYWRIGHT_MODULE || 'playwright')
const browser=await chromium.launch({channel:process.env.BROWSER_CHANNEL||undefined})
try{
 const ctx=await browser.newContext({...devices['Pixel 7']})
 const requests=[]
 const produtos=[{id:22,nome:'Módulo de teste',sku:'TESTE',preco:'100.0000'}]
 let oportunidade
 await ctx.route('**/*',async route=>{
   const req=route.request(), u=new URL(req.url())
   assert.equal(u.host,'sollar.test')
   if(u.pathname.startsWith('/api/v1/b2b/')){
     const body=req.postDataJSON()
     requests.push({url:u.pathname,body})
     if(u.pathname.endsWith('/parceiros'))return route.fulfill({status:202,json:{message:'Solicitação recebida para análise comercial.'}})
     if(u.pathname.endsWith('/sessoes'))return route.fulfill({json:{token:'sessao-de-teste'}})
     assert.equal(req.headers().authorization,'Bearer sessao-de-teste')
     if(u.pathname.endsWith('/painel'))return route.fulfill({json:{perfil:'Revendedor',regiao:'SP',produtos,oportunidades:oportunidade?[oportunidade]:[]}})
     if(u.pathname.endsWith('/oportunidades')){
       assert.deepEqual(body.itens,[{produto_id:22,quantidade:2,preco_esperado:'100.0000'}])
       oportunidade={uuid:'teste',titulo:body.titulo,etapa:'Solicitação de orçamento',numero:'000001',status_pedido:'orcamento',documentos:[]}
       return route.fulfill({status:201,json:{message:'Recebido'}})
     }
     throw Error('Rota de teste inesperada')
   }
   const file=path.join('dist',u.pathname==='/'?'index.html':u.pathname)
   return fs.existsSync(file)?route.fulfill({path:file}):route.fulfill({status:404,body:''})
 })
 const page=await ctx.newPage()
 await page.goto('https://sollar.test/')
 await page.getByRole('link',{name:'Quero ser parceiro'}).tap()
 for(const [name,value] of Object.entries({nome:'Teste',documento:'11222333000181',telefone:'11999990000',email:'demo@example.test',regiao:'SP'}))await page.locator('[name="'+name+'"]').fill(value)
 await page.getByRole('checkbox').check()
 await page.getByRole('button',{name:'Solicitar análise'}).tap()
 await page.getByText('Solicitação recebida para análise comercial.').waitFor()
 await page.goto('https://sollar.test/#portal')
 await page.getByLabel('Convite de acesso').fill('a'.repeat(64))
 await page.getByRole('button',{name:'Acessar portal'}).tap()
 await page.getByLabel('Quantidade').fill('2')
 await page.getByRole('button',{name:'Solicitar orçamento dos itens'}).tap()
 await page.getByText('Pedido 000001 · orcamento').waitFor()
 assert.equal(requests.filter(x=>x.url.endsWith('/oportunidades')).length,1)
 console.log('Fluxo mobile aprovado: cadastro, convite, preço autorizado, carrinho e orçamento. API de teste controlada.')
} finally {await browser.close()}

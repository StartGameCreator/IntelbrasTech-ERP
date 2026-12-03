import {useState} from 'react'
import {ArrowUpRight, BatteryCharging, Cable, ChevronRight, ClipboardList, FileText, GraduationCap, Layers3, PanelsTopLeft, PlugZap, Ruler, ShieldCheck, Sun, Wrench} from 'lucide-react'

const solucoes=[
 {nome:'Geração fotovoltaica',icon:PanelsTopLeft,resumo:'Sistemas conectados à rede para imóveis residenciais, comerciais e rurais.',dados:'Separe o consumo médio mensal em kWh, a localização e as condições de instalação. Com esses dados, estime a potência do gerador.',acao:'Abrir dimensionador',link:'#dimensionar'},
 {nome:'Armazenamento',icon:BatteryCharging,resumo:'Baterias e sistemas híbridos para cargas que precisam de autonomia.',dados:'Liste as cargas prioritárias, a potência de cada uma e as horas de autonomia desejadas. Inclua os inversores existentes na solicitação.',acao:'Preparar solicitação',link:'#solicitar-armazenamento'},
 {nome:'Mobilidade elétrica',icon:PlugZap,resumo:'Infraestrutura de recarga em residências, condomínios e empresas.',dados:'Informe o veículo, a quantidade de vagas, o tempo disponível para recarga e a alimentação elétrica do local.',acao:'Preparar solicitação',link:'#solicitar-recarga'},
 {nome:'Engenharia e homologação',icon:Ruler,resumo:'Escopo técnico e documentação para avaliar a conexão do projeto.',dados:'Informe a concessionária, a potência pretendida, a cidade e se já existe geração no imóvel. A equipe comercial avalia o serviço e o encaminhamento.',acao:'Preparar solicitação',link:'#solicitar-engenharia'},
 {nome:'Assistência técnica',icon:Wrench,resumo:'Triagem comercial de manutenção, ampliação e desempenho de sistemas.',dados:'Reúna marca, modelo, potência instalada e sintomas observados. Registre o que mudou na geração e desde quando.',acao:'Preparar solicitação',link:'#solicitar-assistencia'},
 {nome:'Financiamento solar',icon:Layers3,resumo:'Consulta comercial sobre condições para o investimento do cliente.',dados:'Informe o valor do projeto, a entrada prevista e o prazo desejado. A solicitação vai para análise comercial. Crédito e condições dependem da instituição financeira.',acao:'Preparar solicitação',link:'#solicitar-financiamento'}
]
export const assuntos:Record<string,string>={armazenamento:'Armazenamento de energia',recarga:'Mobilidade elétrica',engenharia:'Engenharia e homologação',assistencia:'Assistência técnica',financiamento:'Financiamento solar'}
const duvidas=[
 ['Preciso escolher uma marca para dimensionar?','Você pode começar pelo consumo do cliente, pelas horas de sol pleno do local e pelo desempenho estimado. A potência de referência por módulo é opcional.'],
 ['Como recebo acesso ao portal?','Cadastre seu perfil profissional e sua região. Após a análise, a equipe envia um convite de uso único ao responsável. O convite vale por 30 minutos após a emissão.'],
 ['Quem define o valor da proposta?','O parceiro informa o preço de venda, a validade e as condições do cliente. O PDF reúne essas condições e o dimensionamento associado ao projeto.'],
 ['Onde acompanho o retorno comercial?','Entre no portal e consulte Projetos e solicitações. Cada oportunidade tem uma etapa de atendimento. Quando houver um pedido vinculado, você também verá seu número e o status disponível.']
]
export function Solucoes(){
 const [ativa,selecionar]=useState(0)
 const item=solucoes[ativa],Icon=item.icon
 return <section className="solutions"><div className="section-title"><div><small>Soluções para o integrador</small><h2>O que seu projeto precisa?</h2></div></div>
 <div className="solution-grid"><div className="solution-list">{solucoes.map(({nome,icon:I},i)=><button key={nome} type="button" aria-pressed={i===ativa} onClick={()=>selecionar(i)}><I size={20}/>{nome}<ChevronRight size={16}/></button>)}</div>
 <article className="solution-detail" aria-live="polite"><Icon size={38}/><h3>{item.nome}</h3><p>{item.resumo}</p><h4>Para iniciar a avaliação</h4><p>{item.dados}</p><a href={item.link}>{item.acao} <ArrowUpRight size={16}/></a></article></div></section>
}
export function Guia(){
 return <section className="guia"><small>Guia do parceiro</small><h2>Do levantamento à proposta</h2><div className="guide-grid">{[
 {Icon:ClipboardList,t:'Levante o consumo',p:'Use o histórico em kWh da unidade consumidora. No dimensionador, a opção de 12 meses calcula a média das faturas e mostra a variação entre os meses.'},
 {Icon:Sun,t:'Estime a geração',p:'Use as horas de sol pleno da região e um desempenho compatível com o projeto. Sombreamento, orientação, perdas e área disponível precisam ser conferidos em campo.'},
 {Icon:FileText,t:'Apresente a proposta',p:'Salve o cálculo no portal. Na oportunidade, registre o valor final, as condições e a validade para emitir a proposta em PDF em nome do parceiro.'}
 ].map(({Icon,t,p})=><article key={t}><Icon/><h3>{t}</h3><p>{p}</p></article>)}</div>
 <h2>Perguntas frequentes</h2>{duvidas.map(([q,a])=><details key={q}><summary>{q}</summary><p>{a}</p></details>)}</section>
}
export default function Inicio(){return <>
 <section className="solar-cover"><img src="/imagens/geracao-fotovoltaica.jpg" alt="Módulos fotovoltaicos instalados em campo" fetchPriority="high"/><div className="cover-content"><span className="cover-label"><Sun size={16}/> Plataforma solar B2B</span><h1>Do consumo à proposta solar.</h1><p>Dimensione o sistema do seu cliente, organize a negociação e apresente uma proposta com a sua marca comercial.</p><div className="cover-actions"><a className="cta" href="#dimensionar">Dimensionar projeto <ArrowUpRight size={17}/></a><a href="#cadastro">Quero ser parceiro</a></div></div></section>
 <div className="quick-links">{[{Icon:PanelsTopLeft,t:'Meus projetos',p:'Etapas e propostas',l:'#portal'},{Icon:Cable,t:'Soluções e serviços',p:'Preparar uma solicitação',l:'#solucoes'},{Icon:GraduationCap,t:'Guia do parceiro',p:'Consumo, geração e venda',l:'#guia'}].map(({Icon,t,p,l})=><a key={l} href={l}><Icon/><span><strong>{t}</strong><small>{p}</small></span><ChevronRight size={16}/></a>)}</div>
 <Solucoes/><section className="partner-call"><ShieldCheck size={32}/><div><h2>Seja um parceiro SOLLAR.TECH</h2><p>Integradores, instaladores, engenheiros, revendedores e representantes podem solicitar análise cadastral para atender seus clientes pelo portal.</p></div><a className="cta" href="#cadastro">Cadastrar meu perfil</a></section><Guia/></>}

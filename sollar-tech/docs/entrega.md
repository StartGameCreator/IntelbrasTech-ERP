# Contrato e cobertura da entrega

## API v1 B2B

Todos os caminhos abaixo têm prefixo `/api/v1/b2b`. Respostas de validação usam HTTP 422. O frontend apresenta a mensagem da API. O servidor aplica limites por rota.

| Método e caminho | Identidade | Efeito |
|---|---|---|
| POST /parceiros | Público com aceite | Cadastro, tarefa e lead na mesma transação. Reenvios do mesmo documento na empresa retornam a mesma confirmação genérica. |
| GET /crm/canal | Funcionário com crm.view | Retorna o ID do pipeline da empresa para a troca de quadro. |
| PATCH /parceiros/{uuid}/analise | Administrador do ERP da empresa | Registra decisão cadastral e tabela opcional, revoga acessos e emite convite se aprovado. |
| POST /sessoes | Convite de uso único | Troca convite pelo token de sessão do parceiro. |
| POST /sessoes/encerrar | Bearer do parceiro | Revoga o token apresentado. |
| GET /painel | Parceiro aprovado | Retorna perfil, região, equipamentos da tabela autorizada, orçamentos, etapa, rastreio e referências de propostas do próprio parceiro. |
| POST /oportunidades | Parceiro aprovado | Recebe título e chave UUID. Com dimensionamento, recalcula e registra as premissas e a potência no CRM. A potência do módulo é opcional. Com itens, valida preço e quantidade e persiste pedido em orçamento, linhas, lead e tarefa. |
| POST /propostas | Parceiro aprovado | Recebe oportunidade, nome e e-mail do cliente, preço final, condições, validade e chave UUID. Guarda os dados de emissão e o vínculo do cliente com o parceiro. |
| GET /propostas/{uuid}/pdf | Parceiro proprietário | Gera o PDF da proposta com as condições registradas na emissão. |

## Pipeline e segurança

O pipeline **Negócios B2B** é associado pelo ID em `sollar_canais`. O indicador legado `ativo` permanece falso neste funil porque os módulos antigos usam o primeiro ativo como destino implícito. O CRM consulta o pipeline B2B pelo ID explícito. As quinze etapas comerciais seguem a sequência do pedido original, com etapas adicionais para perda, cancelamento e suspensão. Os registros distinguem a origem SOLLAR.TECH e o canal B2B. O campo de status operacional do pedido continua independente da etapa do CRM.

O documento de cadastro é cifrado e indexado por HMAC com escopo da empresa. A chave da aplicação deve integrar o backup seguro. O cadastro público não divulga IDs existentes nem autoriza acesso. Convites e tokens são aleatórios e persistidos por digest. A autorização administrativa ocorre no backend. O parceiro não recebe uma identidade de funcionário do ERP. A tabela comercial precisa pertencer à empresa. O pedido recebe os preços consultados pelo servidor. O PDF usa um conjunto explícito de campos sem custo, preço de aquisição ou margens internas.

## Evidência de validação

- A suíte original executou 20 testes com 81 asserções em SQLite antes das extensões.
- A suíte com cadastro, aprovação, acesso, orçamentos e propostas executou 24 testes com 136 asserções em SQLite e em PostgreSQL 18 descartável. Compose de produção declara PostgreSQL 16. A validação na versão exata de destino integra a homologação.
- Foram exercitados bloqueio por alteração de preço, rollback, reenvio idempotente, separação entre parceiros, revogação por suspensão, aprovação, emissão de PDF e proteção de download.
- Três testes unitários verificaram o dimensionamento por demanda sem módulos definidos, o arredondamento quando há potência de referência e a rejeição de entradas inválidas.
- A interface compilada passou no teste móvel de cadastro, convite, catálogo e solicitação de orçamento, com API controlada. O teste móvel de projeto usou Laravel e SQLite reais com dados de homologação. Desde a página pública, o visitante transferiu o cálculo para o portal autenticado na mesma aba, sem redigitar os valores. O parceiro sem tabela de preços informou 500 kWh/mês, 5 horas de sol pleno e desempenho de 80%, salvou a oportunidade e baixou a proposta em PDF.
- Os builds do ERP Vue e da aplicação React passaram. A verificação da prévia social protegida passou.

## Arquivos e decisões

O frontend SOLLAR.TECH, seu lockfile, fontes, testes e documentação ficam em `sollar-tech/`. O backend novo fica em `config/sollar.php`, `routes/sollar.php`, `app/Http/Requests/Sollar`, `app/Http/Controllers/Api/V1/Sollar`, `app/Services/Sollar`, `resources/views/sollar`, quatro migrations aditivas e três classes de teste `Sollar*Test`. A única extensão no roteador existente inclui o novo arquivo de rotas. No ERP Vue, `CRMView.vue` oferece a troca de funil e monta o componente novo `SollarAnalise.vue` para aprovação. Não havia repositório Git na pasta entregue.

## Trabalho pendente para aceitação integral

A jornada disponível termina no orçamento e na proposta comercial. O cadastro completo com documentos privados, recuperação de acesso, preços e descontos avançados, faturamento do checkout, pagamento, conciliação, devoluções, frete, comissões, benefícios, capacitação, garantias, acompanhamento técnico e indicadores completos exigem desenvolvimento e homologação. A ferramenta atual estima potência e geração on-grid. Ela não valida strings, MPPT, limites térmicos ou baterias, e não libera kits elétricos automaticamente.

A conexão a gateways, transportadoras, fabricantes, serviços financeiros e assinatura depende das APIs autorizadas e das credenciais do ambiente adequado. Os testes atuais não cobrem provedor externo, recebimento financeiro, emissão fiscal ou publicação. Política de retenção, conteúdo institucional definitivo e revisão de privacidade ainda são necessários antes do uso com público real.

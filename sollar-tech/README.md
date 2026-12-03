# SOLLAR.TECH

Frontend independente em React e TypeScript. O cadastro e a operação comercial usam o Laravel da IntelbrasTech. Este diretório contém uma entrega parcial para homologação.

## Instalação local

Instale as versões registradas no lockfile com `pnpm install --frozen-lockfile` neste diretório. Configure `VITE_B2B_API` no arquivo local de ambiente com a URL da API de homologação, terminando em `/api/v1/b2b`. Execute `pnpm dev`. Para gerar o pacote estático execute `pnpm build`. A saída fica em `dist/`. Use `pnpm test` para os cálculos e, após compilar, `node tests/portal.e2e.mjs` com Playwright e Chromium disponíveis. O teste de interface utiliza respostas controladas e não requer dados de clientes.

## Configuração do ERP de homologação

O fluxo principal é por projeto. Em **Dimensionar projeto solar**, informe consumo, horas de sol pleno do local e desempenho estimado. A potência por módulo é opcional. No portal do parceiro, **Salvar projeto no CRM** registra as premissas e o resultado em **Negócios B2B**. O projeto pode virar proposta em PDF independentemente de fabricante, tabela de preços ou carrinho. A seleção de equipamentos só aparece quando há produtos autorizados.

1. Use uma cópia de homologação com as dependências do `composer.lock`, bcmath, DomPDF, APP_KEY e o driver PostgreSQL habilitados.
2. Com backup verificado, examine `php artisan migrate:status`. Aplique as quatro migrations `2026_12_02_12*` da SOLLAR.TECH na ordem cronológica, usando `php artisan migrate --path=database/migrations/NOME_DO_ARQUIVO.php` para cada arquivo. Não execute migrations alheias durante a implantação deste módulo.
3. Defina `SOLLAR_EMPRESA_ID` e `SOLLAR_RESPONSAVEL_ID` para o registro da empresa e o vendedor responsável. Ative `SOLLAR_HABILITADO=true` somente após a configuração. Recarregue o cache de configuração conforme a rotina do ambiente.
4. Inclua a origem HTTPS exata do frontend na configuração CORS, preservando as origens existentes. O frontend não contém segredos. A URL da API é incorporada no build.
5. Envie um cadastro de teste. No CRM, abra **Negócios B2B**, abra o lead de cadastro e, como administrador, registre a decisão e selecione a tabela de preços. Entregue o convite diretamente ao responsável identificado. Ele pode usá-lo uma vez, durante 30 minutos. A sessão dura oito horas. Uma nova decisão revoga os acessos anteriores.
6. Com o parceiro aprovado, adicione itens ao carrinho e solicite o orçamento. Confira número, linhas e total no ERP e o cartão no CRM. O estado inicial do pedido é orçamento. Preço desatualizado exige revisão. No painel do parceiro, informe o preço ao consumidor e baixe a proposta em PDF.

## Homologação e publicação na Hostinger

Crie um site de homologação separado com HTTPS. Prepare o backend Laravel e o PostgreSQL em uma infraestrutura que suporte os requisitos acima. O frontend estático pode ser hospedado independentemente. Configure a URL HTTPS da API antes de compilar. Em hPanel, selecione **o site SOLLAR.TECH** e envie o conteúdo de `dist/` para seu diretório público. As rotas internas atuais usam fragmentos e funcionam ao recarregar a página. Restrinja o cache longo aos assets com hash. Faça o navegador revalidar o HTML.

Confira HTTPS, CORS, cadastro, aprovação, preço, orçamento e PDF no endereço de homologação. O endpoint Laravel `/up` verifica a disponibilidade básica. Monitore também as falhas 5xx e o tempo de resposta dos endpoints B2B. Antes de promover a versão, valide o backup em um banco separado, guarde os builds anteriores e registre a versão do backend. A publicação e as mudanças de DNS dependem de autorização expressa e identificação do site correto no hPanel. [Publicação de arquivos na Hostinger](https://www.hostinger.com/br/tutoriais/como-fazer-o-upload-do-seu-website/)

## Rollback

Desabilite o canal com `SOLLAR_HABILITADO=false` e atualize o cache de configuração. Retorne o frontend e o backend à versão anterior aprovada. Preserve as tabelas aditivas e as relações com os leads e pedidos já emitidos. Antes de reativar, revise as solicitações recebidas no intervalo, as sessões e os pedidos em andamento. O rollback de dados depois de receber negócios reais precisa de avaliação própria.

Consulte [auditoria](docs/auditoria.md) e [contrato e cobertura](docs/entrega.md).

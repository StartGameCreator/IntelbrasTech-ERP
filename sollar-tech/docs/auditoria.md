# Auditoria inicial da SOLLAR.TECH

O backend declara Laravel 13, PHP 8.3 ou superior, Sanctum e DomPDF. O frontend institucional usa Vue 3 e Vite 5. O diretório entregue não contém metadados Git. O perfil de desenvolvimento configura SQLite e a composição de produção configura PostgreSQL 16. O responsável aprovou PostgreSQL para a SOLLAR.TECH. A auditoria usa código e migrations locais, sem consultar registros de produção.

## Reaproveitamento

| Domínio | Recurso existente | Decisão |
|---|---|---|
| CRM | Pipeline, PipelineEtapa, Lead, CrmAtividade, histórico e Kanban | Usar as mesmas tabelas. Selecionar o funil pelo ID e preservar a seleção implícita do primeiro ativo nos canais anteriores. |
| Catálogo | Produto, ProdutoImagem, ProdutoDocumento, ProdutoComposicao, ProdutoFornecedor | Projetar uma resposta B2B com campos públicos explícitos. Os custos e margens pertencem ao ERP. |
| Preços | TabelaPreco e ProdutoListaPreco | Vincular o parceiro a uma tabela autorizada antes de expor preços. |
| Operação | Pedido, PedidoItem, Estoque, NotaFiscal, ContaReceber, PedidoEnvio e transportadoras | Usar o ciclo operacional existente. A posição do cartão no CRM não confirma pagamento, baixa de estoque ou entrega. |
| Serviços | OrdemServico, PortalChamado, integrações fiscais e logística | Manter os adaptadores existentes e exigir autorização específica por parceiro para servir documentos. |
| Identidade | Sanctum autentica Usuario e o middleware empresa pressupõe usuário interno | Manter a identidade externa separada da credencial do funcionário. O escopo HasEmpresa sozinho não separa parceiros da mesma empresa. |

## Linha de base

A cópia contém 89 arquivos em database/migrations e 11 classes de teste nos diretórios Feature e Unit. A verificação da prévia social protegida passou. A suíte usa transações e inclui testes que gravam empresas, leads e atividades. Executá-la em uma cópia temporária, com uma base nova, preserva os registros comerciais. O código de implantação define PostgreSQL, mas o banco efetivamente instalado no domínio de produção não foi inspecionado.

Não habilitar preços, financiamento, captura de pagamentos, monitoramento de usinas ou expedição sem vínculos comerciais e adaptadores validados. Não configurar DNS ou publicar o domínio nesta etapa.

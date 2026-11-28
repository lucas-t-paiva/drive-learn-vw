# Banco de dados e migrations

## Fonte de estrutura

`database/schema.sql` é uma base histórica. A estrutura efetiva resulta das evoluções PHP em `database/migrate_*.php` e dos SQLs em `database/migrations/`. `schema_migrations` registra versões, mas sua presença não garante que a estrutura inteira esteja compatível ou que uma importação parcial tenha sido desfeita.

Para um novo ambiente, prefira backup sanitizado de uma base compatível. Se partir do zero, importe o schema numa base descartável, revise os scripts de evolução de acesso/frota/categorias/documentos/vídeos/marcas e aplique as migrations necessárias em ordem, validando a estrutura. Esses scripts executam SQL assim que chamados: não os rode na produção para inspeção. Não existe um instalador único homologado que recrie toda a produção sem intervenção.

## Relações principais

| Área | Tabelas ou famílias de tabelas | Relação |
| --- | --- | --- |
| Identidade | `usuarios`, `perfis`, `permissoes`, `perfil_permissoes` | Perfil concede ações por recurso |
| Empresas | `empresas`, `usuario_empresas`, `empresa_clientes`, `clientes`, `estados`, `cidades` | Identidade pode ter perfis diferentes em empresas diferentes |
| Marcas | `marcas`, `usuario_marcas`, `video_marcas` | Escopo de conteúdo por fabricante |
| Produto | `familias`, `modelos`, `modelo_documentos`, `modelo_especificacoes_tecnicas`, `modelo_precos` | Marca → família → modelo; fontes e preços separados |
| Frota | `frotas`, normas de emissão | Composição de cliente com quantidade e modelo ou referência livre |
| Treinamento | `categorias`, `subcategorias`, `videos`, `video_familias`, `video_modelos` | Vídeos por sistema/função e compatibilidade de veículos |
| Aprendizagem | `video_visualizacoes`, `feedbacks` | Progresso e avaliação do usuário |
| Assistente | `assistente_respostas`, `assistente_interacoes`, `assistente_interacao_fontes`, `assistente_limites` | Resposta reutilizável, interação e snapshots de fontes |
| Atendimento | `service_reports`, `service_report_messages`, `service_report_history`, `service_report_attachments` e tabelas de soluções/satisfação | Conversa, evolução e evidências do chamado |
| Triagem | `master_categories`, `category_terms`, `service_priorities`, `setores`, `usuario_setores` | Classificação e responsabilidade; SLA na prioridade |
| Benchmark | `benchmark_configuracoes`, `benchmark_categorias`, `benchmark_atributos`, `benchmark_valores`, `benchmark_evidencias`, `benchmark_analises` e vínculos | Configurações → valores de componentes → análises |
| Acesso solicitado | `access_requests` | Dados informados e rastreio da revisão/criação do usuário |
| Comparações | `catalogo_comparacoes_salvas` | Predefinições pessoais de modelos |
| Sessões e avisos | Tokens de lembrar, códigos de recuperação e `notificacoes_lidas` | Persistência de autenticação, recuperação e leitura |

Nomes de colunas, índices, enums e foreign keys completos devem ser consultados nos scripts de criação e no schema do ambiente. Alguns ambientes legados podem conter colunas antigas em inglês; migration 022 trata a taxonomia legada.

## Atualizações recentes

| Migration | Dependência ou cuidado |
| --- | --- |
| 041 | eActros 600 e BYD apresentados oficialmente; envia também o PDF correspondente |
| 042 | `access_requests`; necessário para solicitação e revisão de acesso |
| 043 | Telefone/chapa, índices únicos e proteção de nome de modelo; duplicidades antigas exigem revisão |
| 044 | Comparações pessoais salvas do catálogo |

Na 043, nomes duplicados de modelos são listados e o índice desse nome não é criado até correção/reexecução. Não apague nem renomeie em massa sem avaliar frota, vídeos, benchmark e relatórios vinculados. Telefone/chapa duplicados interrompem a preparação dos índices.

## Procedimento de alteração

1. Faça backup do banco correto e dos arquivos vinculados.
2. Compare versão do servidor, charset/collation e estrutura real com a migration.
3. Teste em cópia sanitizada, com casos de dados existentes e reexecução quando prevista.
4. Entregue SQL datado, fontes, dependências e instruções dos arquivos associados.
5. O responsável importa manualmente na HostGator e confere os resultados.
6. Publique o código compatível e homologue.

DDL pode efetuar commit implícito no MySQL. Uma transação não garante rollback de toda migration. Reexecutar um arquivo não é automaticamente seguro: examine seus comandos e a idempotência, inclusive de cargas de dados.

Evite `ADD COLUMN IF NOT EXISTS` quando o MySQL de destino não suportar; consulte `information_schema`. Evite reutilizar a mesma tabela temporária repetidamente em um `UNION`, causa histórica do erro 1137. Nas comparações de texto entre estruturas legadas, alinhe collation explicitamente quando necessário. Não desative foreign keys para esconder IDs inválidos.

## Dados oficiais e preço

Preserve URL e data da consulta. Zero, vazio, desconhecido e não aplicável não são sinônimos. Preço deve vir de fabricante/configurador oficial, com versão, ano e condições; ausência de preço não autoriza estimativa. Modelo apresentado, protótipo e comercialização disponível são estados diferentes.

# Convenções e manutenção

## Alterações de código

1. Confirme que está na cópia servida/pretendida e leia as regras locais do repositório.
2. Preserve mudanças não relacionadas; compare alterações do servidor antes de sincronizar.
3. Localize handler, autorização, consulta, view, JS e CSS do fluxo.
4. Altere o menor conjunto coerente, incluindo validação no servidor.
5. Adicione testes e atualize a documentação afetada.
6. Entregue instruções de SQL/assets e limitações de homologação. Commit/push são ações separadas.

## PHP e dados

Use tipos e PDO parametrizado, mensagens amigáveis e operações em transação quando representam uma unidade de negócio. Não registre sucesso antes do commit. Arquivos movidos durante uma transação exigem limpeza compensatória; filesystem não participa do rollback do MySQL.

Antes de excluir, confira os vínculos. Preferir inativação quando há histórico. Não exclua dados reais para resolver duplicidade ou foreign key. IDs de empresa, usuário e marca enviados pelo navegador nunca determinam acesso por si só.

## Formulários e modais

Reutilize `modal`, `modal-dialog`, `modal-content`, `form-grid`, `modal-actions` e as classes comuns de botão. Evite CSS específico para cada botão. Mantenha exclusões com confirmação; valide a camada visual do modal de confirmação sobre o modal de edição.

`modal-validation.js` intercepta formulários POST em modais, preserva os campos/arquivos no erro e usa uma notificação interna. Eventos próprios devem respeitar `event.defaultPrevented` e evitar dupla submissão. Uma resposta HTML de login não pode ser tratada como salvamento concluído.

Select simples pesquisável não pode ser usado como seletor múltiplo: o enhancer ignora `multiple`. Os múltiplos nativos têm busca e contador próprios, preservando seleções ocultas pela pesquisa. Grupos de checkbox usam `selection-grid`; atenção a foco visível, textos extensos e colunas no celular. Selects em modais reposicionam a lista conforme o espaço visível.

Não use `overflow: visible` indiscriminadamente no modal inteiro para resolver um dropdown: pode quebrar a rolagem e o rodapé. Não remova `min-width: 0` de filhos de grid/flex sem testar nomes longos. CSS posterior pode sobrescrever regras anteriores; confira a ordem em `header.php` e as regras específicas de vídeo/benchmark.

## JavaScript

Preserve os atributos `data-*` usados pelos módulos. Ao substituir HTML via AJAX, reavalie eventos e inicialização de selects; não dependa de handlers presos às linhas removidas. Construa texto com `textContent`. Limite solicitações repetidas, preserve foco e trate abort/timeout sem apresentar dados incompletos como completos.

Use aviso dentro do formulário ou componente de notificação existente em vez de acrescentar `alert()` como padrão. Ainda há usos históricos de alertas nos scripts; a padronização não deve ser considerada integral sem revisar cada fluxo.

## SQL e documentação

Novo SQL: arquivo datado com número incremental, finalidade, dependências e instrução de assets. Evite reescrever migrations já aplicadas; prefira correção incremental quando necessário. Idempotência precisa ser testada, não apenas declarada.

Atualize o guia funcional, banco, segurança ou integração correspondente. Se criar variável de ambiente, documente o nome e um exemplo sem segredo. Registre decisões técnicas, motivo e impacto de compatibilidade; não misture promessa comercial com comportamento implementado.

## Limitações e próximos cuidados

- Não existe instalação única de schema final homologada em todos os bancos suportados.
- Testes automatizados são regressões pontuais; falta cobertura integral de endpoints, concorrência e permissões reais.
- Tabelas locais carregam HTML paginado; bases grandes devem evoluir para busca/paginação efetivamente no servidor.
- SMTP é síncrono, sem outbox durável. Nem todos os eventos de atendimento disparam e-mail.
- Configurações/modelos/preços são curados; anúncios não garantem homologação ou disponibilidade comercial.
- A interface ainda possui CSS extenso e scripts compartilhados grandes. Refatore por componente com testes antes de remover regras históricas.
- Conteúdo pessoal, mídia e snapshots exigem política de retenção, backup e revisão de permissões de publicação.
- O workflow atual não incorpora lint/testes como etapas obrigatórias antes do deploy; execute-os na entrega ou evolua o pipeline com homologação.

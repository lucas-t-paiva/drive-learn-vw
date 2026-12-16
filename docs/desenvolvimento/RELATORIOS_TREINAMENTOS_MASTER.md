# Relatórios de treinamentos — exclusivo Master

Atualização: 15/12/2026. Tela `/relatorios` e exportação CSV restritas ao perfil reconhecido por `is_master()` (slug `administrador`). Permissões `reports.view` em outros perfis não concedem acesso. A navegação e a notificação de feedbacks também são restritas ao Master. O bloqueio é aplicado na rota e novamente no carregador/exportador/view.

## Participação, progresso e avaliação

- Unidade de contagem: **pessoa + treinamento**. Várias sessões não geram novas participações ou conclusões. Uma pessoa pode representar duas participações quando acessa dois vídeos, mas permanece uma pessoa única no indicador de alcance.
- Progresso: maior percentual entre todas as sessões da participação. Não somar percentuais, nem usar a sessão mais recente quando ela representa uma reprise.
- Conclusão: existe sessão com conclusão registrada ou percentual >= 90%. Uma reprise incompleta não desfaz a conclusão. O percentual real continua visível; não se força 100% ao atingir 90%.
- Em andamento: iniciou e ainda não possui conclusão. Não inferir abandono, tempo efetivamente assistido ou compreensão do conteúdo apenas com esses dados.
- Avaliação atual: última por pessoa/vídeo, ordenada por `feedbacks.criado_em DESC, id DESC`. Não ponderar a média por quantidade de reprises. As demais avaliações permanecem no banco, mas não participam da média atual.
- Nenhuma sessão ou avaliação é apagada ou alterada por esta melhoria. Não há migration obrigatória.

## Escopo e filtros

Master consulta todas as pessoas, inclusive sem empresa e com vínculo VWCO/concessionária/cliente, independente do contexto de empresa selecionado. Filtros opcionais: empresa, setor, perfil, pessoa, categoria, treinamento, situação, nota exata, com/sem avaliação, com/sem comentário ou melhoria e busca textual por pessoa/e-mail/título. Filtros são combinados por AND e aplicados no servidor antes das métricas, paginação e CSV.

Empresa/setor consideram vínculos ativos atuais. Perfil considera o principal da pessoa ou qualquer vínculo empresarial ativo com aquele perfil. Não há fotografia histórica de vínculos na sessão; esses filtros não pretendem reconstruir a estrutura organizacional de meses passados.

Período padrão: últimos 30 dias. Inclui participações com sessão iniciada no intervalo **ou avaliação atual criada no intervalo**. O progresso e a conclusão são consolidados no histórico completo, não apenas no período. Por isso, uma pessoa que concluiu em novembro e reviu em dezembro continua concluída no relatório de dezembro. Os números não devem ser apresentados como “novas conclusões no período”. `ultimo_acesso` usa início/conclusão registrados; não equivale a heartbeat de atividade contínua.

## Interface e exportação

Painel paginado por treinamento com pessoas iniciadas/concluídas/em andamento, progresso e avaliação. Ação “Ver pessoas” mantém os filtros e seleciona aquele vídeo. Detalhamento paginado por pessoa/vídeo inclui identidade, vínculos, progresso, situação, datas, nota e comentários expansíveis. Avaliações têm paginação independente, sem corte fixo de 50 resultados.

Tamanhos de página: 10, 25, 50, 100. Links preservam filtros e as outras paginações. Alterar filtro reinicia paginações; Limpar permanece disponível. Selects usam o componente pesquisável compartilhado; filtros mudam automaticamente e busca textual espera 500 ms. Tabelas desativam a paginação local genérica para não filtrar somente a página carregada. Rolagem horizontal fica no contêiner da tabela em telas pequenas.

CSV exporta todas as participações filtradas, não apenas a página, incluindo avaliação atual e comentários. Escapamento de fórmulas e controle Master no servidor. Não contém contagens de reprises. Os cards da biblioteca não foram alterados nesta etapa.

## Código e validação

`app/reports_module.php`: consolidação SQL, filtros, métricas, paginação, autorização e CSV. `views/pages/reports.php`: interface. `public/assets/js/reports.js`: aplicação automática de filtros. `public/assets/css/reports.css`: layout responsivo. `public/index.php`, `views/layout/header.php`, `app/notifications_module.php`: acesso e navegação. `public/assets/js/app.js`: selects pesquisáveis compartilhados.

Executar `scripts/test_reports_database.ps1` em PowerShell 7. Cria instância MariaDB temporária na porta 33391, somente loopback, com dados fictícios. Não lê credenciais nem acessa banco publicado/local de trabalho. Valida reprises, histórico, filtros, múltiplos vínculos, avaliações além de 50 e bloqueio não Master. Limpa somente o diretório temporário validado do próprio teste. `tests/reports_layout.cjs` valida a view gerada em 1440, 1024, 768 e 390 px com Playwright. PHP lint e Node syntax check complementam a validação.

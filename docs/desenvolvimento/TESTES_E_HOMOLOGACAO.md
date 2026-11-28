# Testes e homologação

## Validações locais

Execute na raiz da cópia correta. Estes comandos não executam migrations nem precisam do banco publicado:

```powershell
Get-ChildItem app,views,public -Recurse -Filter *.php | ForEach-Object {
    & 'C:\xampp\php\php.exe' -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Erro PHP em $($_.FullName)" }
}
Get-ChildItem public/assets/js -Filter *.js | ForEach-Object {
    node --check $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Erro JS em $($_.FullName)" }
}
& 'C:\xampp\php\php.exe' tests/assistant_catalog_regression.php
& 'C:\xampp\php\php.exe' tests/core_audit_regression.php
node tests/modal_layout_regression.cjs
```

Os dois testes PHP usam fixtures e não abrem a conexão configurada. O teste de layout usa Playwright/Edge headless, uma página sintética e os CSS/JS locais. A referência do pacote Playwright no teste é específica do runtime instalado na máquina original; ajuste o import para uma instalação de desenvolvimento aprovada em outra máquina. Não é uma dependência do servidor PHP.

Layout: modais de acesso, vídeos e benchmark em 1366, 768, 390 e 320 px; verificação de overflow, seleção preservada durante busca e opções dentro do viewport. Capturas são geradas em `storage/test-artifacts/` e não devem ser publicadas. Fixtures não substituem testar formulários completos com dados reais autorizados.

Na revisão de 27/11/2026 passaram a checagem de sintaxe de 55 arquivos PHP e 10 JavaScript, os testes PHP e os 12 cenários de layout. Isso não comprova funcionamento de SMTP, API paga, banco remoto ou todos os navegadores.

## Matriz de homologação

Use contas de teste separadas: Master, gestor cliente, colaborador cliente, colaborador VWCO, coordenação e perfil sem a permissão sob teste.

| Área | Cenários mínimos |
| --- | --- |
| Login | E-mail/telefone/chapa, máscara/55, senha incorreta, conta inativa, ambiguidade, banco indisponível |
| Sessão | Lembrar, logout, expiração durante modal, troca de empresa, retirada de permissão |
| Recuperação | Código válido, expirado, reutilizado, cinco tentativas, SMTP indisponível |
| Solicitação | Dados válidos/inválidos, duplicada, consentimento, espera por sessão, aviso ao Master |
| Aprovação | Individual/lote, perfil incompatível, empresa/setor inativo, chapa/e-mail duplicado, rollback do lote |
| Usuários | Foto, senha, telefone/chapa duplicados, edição própria sem mudar permissões |
| Produtos | Marca → família → modelo, ativos/inativos, nomes duplicados, dependências ao excluir |
| XLSX | Exportar/reimportar, ID existente, nome duplicado, aba inválida, sem permissão e referências ausentes |
| Leitor PDF | Texto selecionável, PDF escaneado, formato/tamanho inválido, aplicação e revisão dos campos |
| Biblioteca | Marca autorizada, compatibilidade com frota, progresso, conclusão e avaliação |
| Catálogo | Todos os filtros, reset, comparação 2–5, preço sem fonte, predefinição pessoal e exclusão |
| Benchmark | Criar/editar campos, origem e data, múltiplas evidências, impressão com todas as fotos, prévia HTML |
| Assistente | Consulta de catálogo versus frota, 6x4/6x4T, potência sem unidade, marca sem correspondência, cache isolado |
| Chat de relato | Origem sistema/veículo, seletores dependentes, confirmar/cancelar, anexos e retomada |
| Service Desk | Rascunho, protocolo, categoria/prioridade/setor, primeira interação, SLA, transferências, solução e satisfação |
| Anexos | Link direto bloqueado, rota sem login, chamado de outra pessoa, arquivo inexistente, download autorizado |
| Relatórios | Escopo cliente/empresa, datas, CSV e texto que começa com fórmula |
| Interface | Modal alto/baixo, multiseleção, teclado, textos longos, zoom, celular e dropdown perto do rodapé |
| Tabelas | Mais de uma página, filtro parcial, rede lenta, timeout, botões após hidratação e limpar filtros |

## Banco e arquivos de teste

Use cópia sanitizada e credenciais com menor privilégio. Não envie e-mails a clientes reais nem habilite API paga para testes sem autorização. Antes de testar exclusão, backup e identificação inequívoca do ambiente são obrigatórios.

Não simule sucesso alterando permissões diretamente no banco ou desabilitando foreign keys. Investigue a causa e registre o caso de regressão.

## Critério de entrega

Registre versão do código, migrations necessárias, testes executados e não executados, caminhos de arquivos e plano de reversão. Revise o diff. Lint isolado não autoriza a afirmação “todos os bugs corrigidos”. A aprovação final pertence à homologação do responsável pelo sistema.

## Regressão: endereço de envio dos modais

`tests/modal_endpoint_regression.cjs` verifica o endereço enviado pelo formulário ao editar a própria conta ou outra pessoa, com e sem foto, e com `action` HTML ausente, relativa ou absoluta. Um campo `name="action"` encobre a propriedade nativa `form.action`; por isso o envio deve ler `getAttribute('action')`, usando a URL atual quando o atributo não existir. Não renomear o campo de operação do backend para contornar o problema nem desativar o WAF. Os testes interceptam as requisições, sem gravar dados ou acessar a produção.

## Regressão: comparação por potência e tração no Fale Comigo

Execute `php tests/assistant_catalog_regression.php`. O teste usa dados simulados, sem banco e sem API externa. Ele verifica os IDs enviados ao comparador, aliases como `VWCO` e `Volkswagen`, potência no campo principal ou nas especificações e a leitura de `29.540` como fallback para a nomenclatura VWCO. A busca aceita o mesmo número em cv ou hp sem converter nem alterar a unidade cadastrada. Quando ambas as unidades constam no campo, usa a unidade solicitada. Uma potência cadastrada prevalece sobre o nome; kW e RPM não entram nesse filtro. Mantenha os filtros de registros ativos e de marcas autorizadas.

Execute `php tests/assistant_response_regression.php <porta>` somente contra uma instância MariaDB/MySQL local descartável, com banco `test`. O teste cria tabelas temporárias e confirma que o mesmo contexto pode ser gravado duas vezes sem erro, mantendo interações separadas. O catálogo calcula o resultado a cada consulta; o identificador inclui o recorte comparado e o salvamento preserva respostas e estados de moderação já existentes.

## Regressão: nova conversa após avaliação

`php tests/assistant_session_regression.php` verifica que a avaliação é gravada antes da limpeza do estado do atendimento, com ou sem comentário. `tests/assistant_conversation_regression.cjs` simula o endpoint e verifica que **Iniciar nova conversa** reabre o menu e o campo de envio, preserva a franquia exibida e permite começar uma consulta ou um relato sem recarregar a página. Reiniciar a interface não apaga o histórico persistido.

## Regressão: edição da própria conta em Usuários

`php tests/user_self_edit_regression.php` verifica a listagem para um usuário não Master com permissão de visualizar e editar, com e sem empresas gerenciáveis. Somente a conta da sessão é incluída fora do filtro administrativo. `tests/user_self_edit_browser.cjs` verifica que o atalho **Editar meus dados** abre o modal preenchido e aceita uma nova senha sem enviar campos de vínculo, perfil, marca ou situação. Os testes usam dados simulados e não gravam contas.

## Regressão: consulta guiada no Fale Comigo

`tests/assistant_guided_regression.cjs` usa o endpoint PHP real com catálogo simulado e testa o fluxo em viewport móvel. Inclui os três segmentos, restrição de marcas por usuário, busca na lista, edição de potência, aceitação de cv/hp, ausência de resultados, abertura do comparador e consumo de uma consulta apenas ao executar a busca. Também verifica o foco em vídeos na jornada de treinamentos e a saída para consulta livre ou relato.

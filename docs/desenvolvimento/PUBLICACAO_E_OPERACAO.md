# Publicação e operação

## Local e hospedagem

A cópia operacional local é `C:\xampp\htdocs\drive-learn-vw`. A cópia em OneDrive não deve ser presumida como a pasta servida pelo Apache. Antes de editar ou fazer commit, confirme o caminho e o repositório correto. Sincronização de arquivos não equivale a commit/push.

Mudanças feitas na interface publicada alteram dados e uploads do servidor. Elas não voltam automaticamente para o computador ou GitHub. Banco compartilhado pode tornar os registros visíveis no local, sem trazer os arquivos. Faça inventário e backup antes de conciliar diferenças.

## GitHub Actions

O workflow [deploy-hostgator.yml](../../.github/workflows/deploy-hostgator.yml) é disparado em push para `main` ou `master` e por execução manual. Ele faz checkout, gera `config/database.production.php` e envia por FTPS para o diretório configurado no YAML. A concorrência cancela publicação anterior em andamento.

Secrets esperados: `HOSTGATOR_DB_NAME`, `HOSTGATOR_DB_USERNAME`, `HOSTGATOR_DB_PASSWORD`, `HOSTGATOR_FTP_SERVER`, `HOSTGATOR_FTP_USERNAME`, `HOSTGATOR_FTP_PASSWORD`. O host de banco no workflow é `localhost`, relativo à hospedagem. Não publique os valores dos secrets.

`scripts/create-production-config.php` gera o override a partir do ambiente do job. Em execução local, o script também escreve configuração: não o chame sem intenção de substituir o override.

O deploy exclui, entre outros, `database/`, `scripts/`, `.github/`, sessões e `uploads/` da raiz. **Não executa SQL nem cria os arquivos `.env.ai` e `.env.mail` por você.** A lista atual não exclui universalmente `public/assets/uploads/`, `docs/`, `tests/`, `tmp/` ou `output/`; revise o que está versionado antes do envio. Não altere a política de sincronização FTP sem testar a preservação de arquivos gerados no servidor.

## Checklist de publicação

1. Confirme o repositório/cópia de trabalho e preserve alterações não relacionadas.
2. Faça backup do banco e das pastas de uploads/documentos, incluindo arquivos existentes apenas na hospedagem.
3. Rode lint e testes; revise o diff e possíveis segredos/arquivos pessoais.
4. Teste as migrations pendentes numa cópia com a versão do banco de destino.
5. Importe manualmente o SQL no banco correto, na janela de manutenção apropriada. DDL pode ter commit implícito.
6. Inclua assets novos e os dois `.htaccess` quando alterados. Preserve credenciais exclusivas do ambiente.
7. Faça commit/push quando autorizado e acompanhe o resultado do Actions.
8. Homologue login, perfis, formulário, uploads e rotas críticas. Limpe cache do navegador quando necessário.

Para mudanças incompatíveis de schema, combine ordem de código/SQL e indisponibilidade controlada: “sempre SQL antes” não é garantia para qualquer futura alteração.

## Backup e reversão

Backup mínimo: banco completo, configuração segura, imagens/documentos do catálogo, evidências de benchmark, anexos de chamados e vídeos enviados. Código no Git não substitui backup dos dados.

Reversão de código deve usar uma versão compatível com o schema atual. Não apague tabelas/colunas para “voltar” sem avaliar os dados criados após a publicação. Restore de banco pode perder registros novos; planeje com o responsável pelo ambiente e teste a restauração.

## Diagnóstico

| Sintoma | Verificação |
| --- | --- |
| Publicado funciona e local não | Base/credenciais, override de produção e IP autorizado no MySQL remoto |
| Login por telefone/chapa não funciona | Migration 043, normalização, duplicidades e usuário ativo |
| Solicitações/comparações indisponíveis | Migrations 042/043 e 044, respectivamente |
| Erro 1452 no chamado | ID de setor/categoria/modelo inexistente; não desative foreign keys |
| HTTP 500 após publicar `.htaccess` | Suporte a `php_value`, mod_rewrite e configuração do Apache |
| Anexo direto retorna 403 | Esperado: abrir pela rota do chamado autenticado |
| Anexo autorizado retorna 404 | Arquivo ausente, caminho inválido ou chamado fora do escopo |
| SMTP falha | Rede, TLS, credencial, remetente autorizado e logs sem divulgar senha |
| Seletor cortado ou sem opções | Cache dos assets, ordem do CSS, atributos do componente e filtros de dependência |
| Busca não encontra registro de outra página | Aviso de carga parcial e limites da tabela local |

Logs não devem guardar código de recuperação, chave de API nem conteúdo pessoal desnecessário. Revise também uso de disco: vídeo, fotos e snapshots podem crescer independentemente do número de usuários.

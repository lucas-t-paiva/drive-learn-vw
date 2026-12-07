# Ambiente e configuração

## Requisitos

PHP 8 com PDO MySQL, sessões, `mbstring`, `fileinfo` e OpenSSL. XLSX exige `ZipArchive`; API exige cURL. Confira GD e as funções de imagem usadas em `bootstrap.php`. Apache precisa de `mod_rewrite` e autorização para aplicar `.htaccess`.

O banco deve suportar JSON e colunas geradas das migrations recentes. MySQL e MariaDB não aceitam necessariamente o mesmo SQL. Valide em uma cópia com a mesma versão da hospedagem; não existe certificação de todas as versões.

## Banco

`config/database.php` usa `config/database.production.php` quando presente. Caso contrário carrega `.env`, preservando variáveis já existentes no processo. Campos: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; charset `utf8mb4`.

Crie `.env` a partir de `.env.example`. Nunca copie credenciais reais para Git, documentação ou capturas de tela. Banco remoto pode exigir autorização do IP de saída; mudanças de IP podem impedir login. Não libere qualquer origem para contornar o bloqueio.

`APP_ENV` consta do exemplo, mas não desliga globalmente todos os recursos de produção. Demonstração exige `DRIVE_LEARN_DEMO=1` no ambiente do processo e hostname local. Quando há override de produção, o carregador de `.env` pode não ser executado. Nunca habilite demonstração na hospedagem.

## SMTP

Crie `.env.mail` a partir de `.env.mail.example`. Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_REPLY_TO` e `MAIL_TIMEOUT`. O transporte está em `password_reset_module.php`.

Gmail pode exigir senha de aplicativo. Use uma conta aprovada para o serviço; não registre senha pessoal no exemplo. Homologue SMTP sem divulgar códigos ou dados de destinatários.

## IA e fichas

Crie `.env.ai` a partir de `.env.ai.example`.

| Variáveis | Uso |
| --- | --- |
| `ASSISTANT_MODE` | `local`, `hybrid`, `openai` |
| `OPENAI_API_KEY` | Credencial da API |
| `OPENAI_TEXT_MODEL`, `OPENAI_TRANSCRIBE_MODEL` | Modelos solicitados |
| `OPENAI_TIMEOUT` | Timeout das chamadas |
| `ASSISTANT_DAILY_LIMIT` | Limite, com possível override do banco |
| `ASSISTANT_MAX_INPUT_TOKENS`, `ASSISTANT_MAX_OUTPUT_TOKENS` | Parâmetros de entrada e saída |
| `MODEL_SHEET_READER_MODE`, `MODEL_SHEET_READER_MODEL` | Modo e modelo próprios do leitor |
| `MODEL_SHEET_READER_MAX_CHARS`, `MODEL_SHEET_READER_PDF_DETAIL` | Limites de leitura |

Nomes de modelos nos exemplos são configurações do projeto, não garantia de disponibilidade na conta. Antes do uso pago, valide modelos, endpoints, orçamento e tratamento dos dados. Os valores de custo mostrados na aplicação são estimativas de código, não tabela comercial atualizada automaticamente.

## Escrita e uploads

PHP precisa escrever em `storage/sessions/` e nas pastas usadas pelos uploads. Não use permissões globais como solução permanente. Alinhe limites dos formulários, `upload_max_filesize`, `post_max_size` e timeouts. Diretivas `php_value` podem ser incompatíveis com PHP-FPM; configure pelo painel autorizado quando necessário.

No cadastro de vídeos, `upload_max_filesize` limita cada arquivo e `post_max_size` limita o envio completo, incluindo capa, transcrição e demais campos. O formulário mostra os valores efetivos reportados pelo PHP; a aplicação limita o arquivo de vídeo a 512 MB mesmo se a hospedagem permitir mais. Deixe margem no limite total e verifique também se o servidor web aplica um limite menor.

Uma resposta **413** indica limite de tamanho, não necessariamente problema de sessão. Quando o envio excede `post_max_size`, o PHP descarta os campos e a aplicação sinaliza isso antes de validar o CSRF. **419** indica que a sessão não pôde ser validada. Na HostGator, confira os valores do domínio conforme o [guia oficial de configurações PHP](https://suporte.hostgator.com.br/hc/pt-br/articles/30818470707219-Como-funcionam-as-configura%C3%A7%C3%B5es-do-PHP); não desative o CSRF nem o WAF para corrigir uploads.

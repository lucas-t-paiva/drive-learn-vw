# Arquitetura do sistema

## Tecnologias e responsabilidades

O Drive Learn é uma aplicação web em **PHP, HTML, JavaScript e CSS**, com **MySQL/MariaDB** para persistência. **Python e Codex** apoiam a manutenção do catálogo fora do fluxo normal do site.

| Tecnologia | Onde atua | Responsabilidade no projeto |
| --- | --- | --- |
| **PHP** | Servidor, em `public/index.php`, `app/` e `views/` | Recebe as requisições, autentica usuários, valida permissões e formulários, aplica as regras do negócio, conversa com o banco via PDO e renderiza as páginas. O leitor de fichas também usa PHP para reconhecer os campos a partir do texto extraído. |
| **HTML** | Templates PHP em `views/` | Define a estrutura das páginas: cards, tabelas, campos, botões e modais. É o que o PHP entrega ao navegador. |
| **JavaScript (JS)** | Navegador, em `public/assets/js/` | Cuida de filtros, interações com modais, comparador e Fale Comigo. Faz requisições ao PHP sem recarregar a página quando necessário. No leitor de fichas, usa PDF.js para extrair o texto do PDF. |
| **CSS** | Navegador, em `public/assets/css/` | Define aparência, espaçamento, largura de colunas, cores, estados visuais e adaptação a celular e desktop. Não valida permissões nem grava dados. |
| **MySQL/MariaDB e SQL** | Banco e arquivos em `database/` | O banco armazena os cadastros e vínculos. SQL consulta e altera os dados; as migrations são arquivos versionados para evoluir o banco e aplicar atualizações controladas do catálogo. |
| **Python** | Ferramentas de manutenção em `scripts/` | Coleta dados de fontes oficiais quando há um script para a marca, baixa PDFs identificados, extrai texto, gera evidências e prepara migrations. Não roda para abrir ou usar o site normalmente. |
| **Codex** | Auditoria agendada fora da aplicação | Pesquisa fontes oficiais, compara achados com os registros de referência do projeto, confere a versão do veículo e entrega alterações rastreáveis para revisão. Não é o backend da plataforma nem o leitor de fichas. |

Apache encaminha as URLs para o PHP. O GitHub Actions publica o código na hospedagem; o workflow atual não roda a auditoria nem importa migrations. Veja [como o catálogo é auditado e quais bibliotecas Python são usadas](INTEGRACOES.md#catálogo-e-checagem-periódica).

## Organização e requisições

Aplicação PHP com renderização no servidor, PDO/MySQL e JavaScript sem framework de interface. Não há ORM nem API independente. Os módulos são conjuntos de funções apoiados em `app/bootstrap.php`.

```text
Navegador
  -> Apache e .htaccess
  -> public/index.php
     -> bootstrap e sessão
     -> rotas públicas de autenticação e solicitação
     -> require_auth e refresh_user_session
     -> handlers de eventos e formulários
     -> mapa rota/recurso e can(recurso, view)
     -> load_* do módulo e PDO
     -> header, view e footer
  -> JavaScript complementa filtros, modais, comparação e chat
```

O `index.php` da raiz encaminha ao front controller. Há regras de URL na raiz e em `public/`, para diferentes disposições do DocumentRoot. Mantenha os dois `.htaccess` coerentes.

## Contratos compartilhados

- `db()` resolve uma conexão PDO por requisição; configuração de produção tem precedência sobre `.env`.
- `user()`, `is_master()`, `active_company_id()`, `can()` e `hydrate_user_context()` controlam identidade e escopo.
- `verify_csrf()` valida POSTs; `csrf_field()` gera o campo oculto.
- `e()` escapa HTML; `url()` respeita a subpasta de instalação.
- `flash()` e `redirect()` implementam mensagens e POST/Redirect/GET. Para `X-Modal-Request: 1`, `flash('error', ...)` devolve JSON 422 e encerra a execução.
- `pagination_params()` fornece página, tamanho e offset; não aplica autorização ao SQL.

Faça rollback e limpeza de arquivos antes de `flash('error', ...)`: o retorno AJAX pode encerrar o processo imediatamente.

## Interface e tabelas

`app.js` reúne componentes comuns e comportamentos de cadastros. Scripts próprios tratam catálogo, benchmark, chat, solicitações, leitura de ficha e validação de modais.

`dynamic-tables.js` busca páginas HTML adicionais e reúne as linhas para filtragem local. Não é uma API SQL de busca por coluna. Há limites de páginas e tempo; na falha, preserva a página original e avisa que a busca é parcial. Parte de `app.js` aguarda `driveLearnTablesReady`.

O catálogo filtra cards renderizados no navegador. O benchmark usa JSON embutido na página. Solicitações de acesso têm atualização AJAX própria do painel.

## Arquivos

Catálogo: `public/assets/images/modelos/` e `public/assets/documents/modelos/`. Benchmark e Service Desk: subpastas de `public/assets/uploads/`. `uploads/` da raiz também existe; não pressuponha que seja o destino de todos os módulos.

Anexos do Service Desk devem usar a rota autenticada. O Apache bloqueia acesso direto à pasta; PHP verifica o chamado antes de ler o arquivo.

Não grave uma subpasta fixa como `/drive-learn-vw/` no banco. Preserve a convenção do módulo e use `url()` ou o resolvedor JavaScript existente. URLs externas são absolutas.

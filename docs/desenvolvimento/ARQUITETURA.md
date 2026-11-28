# Arquitetura do sistema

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

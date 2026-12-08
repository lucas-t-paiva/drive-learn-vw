# Conciliação com produção — 07/12/2026

Exportação fornecida pelo usuário: 339 modelos no catálogo completo. Nenhuma conexão à HostGator.
VWCO: 45 correspondências explícitas; 8 páginas sem cadastro correspondente confirmado.

## Identificação
A versão revisada da 049 identifica registros existentes por slug e marca, sem remover a tração ou misturar nomes iguais de famílias diferentes. Preserva IDs, família, nome, estado ativo, imagens e campos preenchidos. JSON existente tem precedência; a cópia da página atual fica em chave própria.

A ficha anterior permanece vinculada quando já cadastrada. A nova ficha pública pode ser consultada no manifesto e no JSON; trocar automaticamente um anexo enviado pelo usuário não foi autorizado. Isso também significa que o botão de ficha existente continua abrindo o documento anterior até uma substituição revisada pelo administrador.

| Página VWCO | ID existente | Família existente/destino |
| --- | --- | --- |
| Novo e-Delivery 12 | Novo | e-Delivery |
| Novo e-Delivery 17 | Novo | e-Delivery |
| Delivery Express | 1 | Delivery |
| Delivery 6.170 | 6 | Delivery |
| Delivery 9.180 | 7 | Delivery |
| Delivery 11.180 | 2 | Delivery |
| Delivery 11.180 4x4 | 8 | Delivery |
| Delivery 14.180 | 9 | Delivery |
| Constellation 14.210 4x2 | 12 | Constellation |
| Constellation 17.210 4x2 | 3 | Constellation |
| Constellation 18.210 4x2 | 13 | Constellation |
| Constellation 18.260 4x2 | 14 | Constellation |
| Constellation 18.320 4x2 | 15 | Constellation |
| Constellation 26.260 6x2 | 16 | Constellation |
| Constellation 26.320 6x2 | 17 | Constellation |
| Constellation 30.320 8x2 | 18 | Constellation |
| Constellation 27.260 6x4 | 19 | Constellation |
| Constellation 27.320 6x4 | 20 | Constellation |
| Constellation 31.320 6x4 | 21 | Constellation |
| Constellation 32.380 6x4 | 22 | Constellation |
| Constellation 33.260 8x4 | 23 | Constellation |
| Constellation 36.320 8x4 | 186 | Constellation |
| Constellation 19.380 4x2 | 25 | Constellation |
| Constellation 25.380 6x2 | 27 | Constellation |
| Novo Constellation 20.500 4x2 | Novo | Constellation |
| Novo Constellation 25.500 6x2 | Novo | Constellation |
| Novo Constellation 33.500 6x4 | Novo | Constellation |
| Novo Constellation 33.540 6x4 | Novo | Constellation |
| Novo Meteor 28.500 Ultra | 298 | Meteor |
| Novo Meteor 28.540 Ultra | 299 | Meteor |
| Novo Meteor 29.540 Ultra | 300 | Meteor |
| Volksbus 8.180 E (ORE 1) | 44 | Escolar |
| Volksbus 11.180 E (ORE 2) | Novo | Escolar |
| Volksbus 15.210 E (ORE 3) | 46 | Escolar |
| Volksbus 8.180 (ONUREA) | 47 | Escolar |
| Volksbus 11.180 R | 45 | Escolar |
| Volksbus 15.210 R | Novo | Rural |
| e-Volksbus 22L | 30 | Urbano |
| Volksbus 9.180 / S | 31 | Urbano |
| Volksbus 11.180 / S | 32 | Urbano |
| Volksbus 15.210 / S | 33 | Urbano |
| Volksbus 17.230 / S | 34 | Urbano |
| Volksbus 17.260 / S | 35 | Urbano |
| Volksbus 18.320 SL | 36 | Urbano |
| Volksbus 22.260 | 37 | Urbano |
| e-Volksbus 22H | 321 | Urbano |
| Volksbus 9.180 / S | 38 | Rodoviário |
| Volksbus 11.180 / S | 39 | Urbano |
| Volksbus 15.210 / S | 40 | Rodoviário |
| Volksbus 17.230 / S | 41 | Rodoviário |
| Volksbus 17.260 / S | 42 | Rodoviário |
| Volksbus 18.320 SH | 43 | Rodoviário |
| e-Volksbus 18H | 320 | Urbano |

## Código publicado
## Validação da migration revisada

Em MariaDB descartável no loopback, somente as seis tabelas de catálogo da exportação foram carregadas: 339 modelos antes e 347 depois, com 354 documentos totais. A segunda execução manteve as mesmas contagens. Verificações retornaram zero alterações de nomes, slugs, famílias, imagens e estado dos registros anteriores, zero substituições de arquivos/URLs/status dos anexos anteriores e zero perdas de conteúdo do JSON existente. A compatibilidade foi testada em MariaDB local, não no servidor MySQL 5.7.44 da HostGator.

## Diferenças de código
71 arquivos de código idênticos e 27 diferentes/ausentes no local. Nenhum arquivo do ZIP foi instalado sobre o código local. Diferenças não significam necessariamente mudança funcional; podem incluir formatação.

- `index.php`
- `public/assets/css/cards.css`
- `public/assets/css/profile-images.css`
- `public/assets/css/user-access-guard.css`
- `public/assets/css/library-player-controls.css`
- `public/assets/css/reports.css`
- `public/assets/css/fleet.css`
- `public/assets/css/ai-quote.css`
- `public/assets/css/library.css`
- `public/assets/js/ai-quote.js`
- `public/.htaccess`
- `app/reports_module.php`
- `app/dashboard_module.php`
- `app/brands_module.php`
- `app/fleet_module.php`
- `views/pages/clients.php`
- `views/pages/emission_standards.php`
- `views/pages/generic.php`
- `views/pages/ai_quote.php`
- `views/pages/forbidden.php`
- `views/pages/categories.php`
- `views/pages/not-found.php`
- `views/pages/reports.php`
- `views/pages/companies.php`
- `views/pages/organizations.php`
- `views/pages/library.php`
- `views/pages/subcategories.php`

O ZIP e o dump completos não foram copiados para o repositório. Segredos, sessões e dados de usuários não foram incluídos nos relatórios.

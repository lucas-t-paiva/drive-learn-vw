# Drive Learn VWCO

Plataforma PHP de catálogo técnico multimarcas, treinamentos, benchmarking de componentes e relatos de campo. Inclui assistente local ou integrado à API, controle de acesso por empresa e marca e Service Desk com histórico e SLA.

## Documentação para desenvolvimento

Comece pelo [índice técnico](docs/desenvolvimento/README.md). Ele reúne arquitetura, módulos, dados, integrações, configuração, publicação, testes e limitações. Referência do código local em 27/11/2026; dados e configuração do ambiente publicado precisam ser conferidos pelo responsável pela implantação.

## Ambiente local

1. Use `C:\xampp\htdocs\drive-learn-vw` como cópia de trabalho do XAMPP. Não confunda com cópias em OneDrive.
2. Configure Apache com `mod_rewrite` e PHP 8. Homologue a versão exata da hospedagem.
3. Crie `.env` a partir de `.env.example`, com um banco de desenvolvimento. MySQL local não é obrigatório; o banco pode ser remoto.
4. Restaure um backup sanitizado atualizado ou prepare uma instalação nova pelo [guia de banco](docs/desenvolvimento/BANCO_DE_DADOS.md). `schema.sql` sozinho não representa toda a evolução.
5. Configure `.env.mail` para SMTP e, opcionalmente, `.env.ai` para IA. Nunca versione credenciais.
6. Inicie o Apache e abra `http://localhost/drive-learn-vw/`.

Falha de conexão não autoriza login de demonstração. O fallback exige ambiente local e `DRIVE_LEARN_DEMO=1` no processo, exclusivamente para demonstração isolada. Não use em produção.

## Estrutura

| Pasta | Responsabilidade |
| --- | --- |
| `app/` | Domínio, autenticação, permissões e handlers |
| `views/` | Páginas e layout PHP |
| `public/` | Front controller, JavaScript, CSS e arquivos públicos |
| `config/` | Configuração PDO |
| `database/` | Schema, scripts históricos e migrations |
| `scripts/` | Carga, auditoria e implantação |
| `storage/` | Sessões e artefatos de execução |
| `docs/` | Documentação e histórico de pesquisas |
| `.github/workflows/` | Publicação via GitHub Actions e FTPS |

## Publicação

O workflow publica código, mas **não executa migrations**. Faça backup do banco e arquivos, importe o SQL compatível no banco correto e valide os fluxos. Não sobrescreva uploads ou `.env` da hospedagem com os do desenvolvimento.

Consulte [operação](docs/desenvolvimento/PUBLICACAO_E_OPERACAO.md) e [testes](docs/desenvolvimento/TESTES_E_HOMOLOGACAO.md). Credenciais eventualmente presentes em cargas históricas devem ser substituídas; não são credenciais de produção documentadas.

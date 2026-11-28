# Módulos e rotas

## Mapa de páginas

Os nomes da coluna recurso são usados por `can()`, não necessariamente coincidem com a URL. A view normalmente é `views/pages/<recurso>.php`.

| Rotas | Recurso | Código principal e responsabilidade |
| --- | --- | --- |
| `/`, `dashboard` | `dashboard` | `dashboard_module.php`: indicadores, progresso e modelos da frota; cards de escopo somente para Master e clientes |
| `biblioteca` | `library` | `library_module.php`: vídeos publicados, acesso por marcas e compatibilidade com frota do cliente |
| `frota` | `fleet` | `fleet_module.php`: composições, quantidades, modelo catalogado ou nome livre, normas |
| `normas-emissoes` | `emission_standards` | `fleet_module.php`: base de normas de emissão |
| `catalogo-tecnico` | `technical_catalog` | `technical_catalog_module.php`: catálogo, fichas, preços oficiais e comparação de 2 a 5 modelos |
| `benchmark` | `benchmark` | `benchmark_module.php`: configurações, campos homologados, observações, fotos e análises |
| `marcas` | `brands` | `brands_module.php`: fabricantes, logo e fonte oficial |
| `familias`, `modelos` | `families`, `models` | `public/index.php`: cadastros e ações em massa; importação em `model_spreadsheet_module.php` |
| `categorias`, `subcategorias`, `videos` | `categories`, `subcategories`, `videos` | `public/index.php`: taxonomia de treinamento, vínculos, upload/URL e transcrição |
| `empresas-vwco`, `clientes` | `organizations`, `clients` | `access_module.php`: empresas, localidades e relacionamento de atendimento |
| `usuarios`, `permissoes` | `users`, `permissions` | `access_module.php`: identidade, telefone, chapa, empresas, marcas e perfis |
| `setores` | `sectors` | `sectors_module.php`: setores e integrantes |
| `service-desk` | `service_desk` | `service_desk_module.php`: chamados, rascunhos, histórico, anexos, responsáveis, soluções e satisfação |
| `prioridades-service-desk` | `service_priorities` | `service_priorities_module.php`: prioridades e duração dos SLAs |
| `categorias-relatos`, `termos-classificacao` | `report_categories`, `report_terms` | `report_taxonomy_module.php`: categorias mestre e termos ponderados |
| `configuracoes-assistente` | `assistant_settings` | `assistant_settings_module.php`: limites globais e exceções por empresa; Master |
| `cotacao-ia` | `ai_quote` | View e `ai-quote.js`: simulação de custos; não é cobrança nem assinatura |
| `relatorios` | `reports` | `reports_module.php`: aprendizagem, conclusão e avaliações; exportação CSV |
| `solicitacoes-acesso` | Guarda própria de Master | `access_requests_module.php`: revisão, CSV/lista em lote, aprovação/rejeição |

`notifications_module.php` monta a central de notificações e registra leitura. Nem toda notificação da interface corresponde a um e-mail.

## Identidades e solicitações

`solicitar-acesso` é público. Nome, chapa, e-mail, empresa, setor e local informados entram como solicitação, sem criar sessão ou acesso. Empresa/setor informados são texto de referência, não registros oficiais criados automaticamente.

Master pode adicionar até 200 pessoas por CSV UTF-8 ou lista, com seis colunas: `nome;chapa;email;setor;local;empresa`. A lista entra pendente. Aprovação define empresa, perfil compatível, marcas e setor oficial opcional e cria os usuários em transação. O perfil Master não é atribuível em lote. Primeiro acesso usa recuperação de senha; não se distribui uma senha comum. Novas solicitações avisam Masters por SMTP; aprovação não tem aviso automático ao solicitante.

E-mail, telefone e chapa não podem ser reutilizados por outra pessoa. Telefone brasileiro é normalizado para DDD + número, sem máscara/55. Chapa é normalizada em maiúsculas. Telefone/chapa vazios permanecem opcionais. Na edição do próprio usuário, o servidor preserva vínculos, perfil, marcas e situação.

## Catálogo e importação

Família pertence à marca e classifica caminhão, ônibus ou van. Modelo contém campos principais e JSON de especificações. `modelo_especificacoes_tecnicas` armazena valores normalizados e fontes; documentos e preços são tabelas próprias. Não substitua CMT por PBTC. PBT/PBTC são apresentados em kg e algumas especificações são texto variável, não medidas numéricas únicas.

XLSX possui abas relacionadas; importador verifica permissões de cada entidade. Atualizações precisam de identificação consistente de ID/slug. O leitor de ficha apenas propõe campos: o formulário continua exigindo revisão e salvamento.

Comparações pessoais salvam IDs na conta do usuário e reabrem com especificações atuais. Não são snapshots históricos. Modelos inativados/removidos podem impedir a reabertura. Há limite de 100 predefinições por pessoa e nome único dentro da conta.

## Benchmark

- Panorama: configurações de veículos com ano, cabine, mercado e situação comercial.
- Registros: observações de atributos, valor, origem, revisão, confiança e evidências.
- Comparador: referência VWCO e até três concorrentes; não reutiliza uma configuração já selecionada.
- Campos homologados: categorias e atributos com tipo, unidade e critério de comparação.
- Análises: fato observado, fala registrada, interpretação, encaminhamento e estado de análise.

Uma configuração é um recorte de um modelo; uma observação é um valor de componente nesse recorte. Análise não é gerada automaticamente só porque observações existem. Origem manual/IA/importação deve refletir quem produziu o conteúdo. Confiança avalia qualidade do registro, não desempenho do veículo. Relato de motorista não deve ser apresentado como superioridade técnica comprovada.

Evidências aceitam múltiplos arquivos, preservando novas seleções. Exclusões de configurações/campos são limitadas por vínculos. A aba ativa é preservada no navegador. Impressão e relatório HTML são saídas distintas; HTML permite prévia, ampliação e download. Imagens referenciadas por URL exigem acesso ao servidor: o HTML não é necessariamente autossuficiente offline.

## Service Desk

Chat e formulário compartilham classificação e domínio do chamado. Fluxo: falha/melhoria, origem veículo/sistema, marca/família/modelo quando aplicável, descrição, classificação, confirmação. Estados incluem `rascunho`, `novo`, `transferido`, `em_tratamento`, `possivel_solucao`, `finalizado`, `cancelado` conforme o fluxo.

Falha/erro geram incidente (`RE`); melhoria/sugestão geram requisição (`RQ`). Rascunhos usam `DR`. Protocolo usa data e ID preenchido com zeros. SLA vem da prioridade, não da categoria. Durações são minutos e os prazos usam o relógio de calendário do servidor; não há calendário de expediente/feriados documentado como implementado.

Histórico, mensagens e soluções são registros distintos. Recorrência/ticket pai é referência: não presuma encerramento automático dos filhos. Finalização gera informação na central e permite avaliação. Verifique o comportamento efetivo antes de prometer notificações por e-mail para todos os eventos.

## Endpoints de eventos

| Endpoint | Método | Contrato essencial |
| --- | --- | --- |
| `login` | GET/POST | Campo `email` aceita e-mail, telefone ou chapa; senha e CSRF |
| `logout` | POST preferencial | Revoga token de lembrar e encerra sessão |
| `recuperar-senha` | GET/POST | Fluxo próprio em `password_reset_module.php`; código, tentativas, expiração |
| `solicitar-acesso` | GET/POST | Formulário público, CSRF, campos profissionais e consentimento |
| `assistente-evento` | POST | `pergunta`, `assistant_action`, entrada/áudio e anexos; JSON |
| `biblioteca-evento` | POST | `action=start/progress/feedback`, `video_id`, sessão de visualização e CSRF; JSON |
| `modelos/analisar-ficha` | POST | Texto e PDF opcional, CSRF e permissão de modelos; sugestões JSON |
| `catalogo-comparacoes` | POST | `action=list/save/delete`, CSRF; salvar usa `nome` e `modelos[]`, excluir usa `id` |
| `service-desk/anexo` | GET | `id` do anexo; sessão e acesso ao chamado; stream de download |
| `notificacoes` | POST | Chaves de leitura e retorno validado |
| `empresa-ativa` | POST | Troca de contexto para uma empresa autorizada |

Não há contrato versionado de API pública. Nomes de ações/atributos devem ser alterados em conjunto nos handlers e scripts. A autenticação acontece antes dos endpoints internos, exceto rotas públicas explicitamente tratadas.

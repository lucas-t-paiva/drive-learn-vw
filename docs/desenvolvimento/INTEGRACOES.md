# Integrações e automações

## Banco MySQL

PDO é usado diretamente. A hospedagem pode servir produção e uma base separada de desenvolvimento. Usar o mesmo banco nos dois ambientes compartilha dados, mas não sincroniza arquivos nem código. Nunca trate a base de produção como sandbox.

## SMTP e WhatsApp

O transporte SMTP em `password_reset_module.php` abre conexão segura conforme configuração, autentica e envia MIME com versões HTML e texto. É reutilizado para recuperação de senha e aviso de novas solicitações aos Masters ativos. O envio ocorre durante a requisição; não existe fila de e-mail durável com retentativas. Falhas dos avisos são registradas no log e não devem desfazer uma solicitação já salva.

O login consulta telefones de Masters ativos para links `wa.me`. Um contato abre diretamente; vários permitem escolha; nenhum telefone válido mostra indisponibilidade. Isso é um link externo, não integração com WhatsApp Business, bot ou histórico de mensagens. O telefone de suporte é público ao ser apresentado no login: revise os contatos autorizados para essa finalidade.

## IA do assistente

`assistant_module.php` usa `/v1/responses` para texto e `/v1/audio/transcriptions` para áudio. A chave fica no servidor, nunca no JavaScript. O modo local usa regras e conteúdo armazenado; não é uma LLM executada localmente. No híbrido, certas ações estruturadas/analíticas continuam locais e a API pode complementar as demais consultas. No modo OpenAI, o conteúdo autorizado é enviado como contexto ao serviço configurado.

Perguntas, respostas, custos estimados, latência e fontes são registrados. `assistente_interacao_fontes` preserva snapshots, incluindo transcrição quando disponível. Isso não significa que todo vídeo foi transcrito automaticamente: texto deve existir ou ser obtido por um fluxo efetivamente configurado. Não prometa ingestão automática de qualquer link do YouTube.

Limites diários podem vir de `assistente_limites` por empresa/global, com fallback da variável de ambiente. Etapas do relato têm tratamento separado da franquia de consultas. Configurar a chave não garante compatibilidade dos nomes de modelo, orçamento, liberação de áudio ou aceitação do PDF pela API; homologue cada recurso pago.

## Voz e vídeos

`assistant.js` usa capacidades do navegador para reconhecimento/síntese quando disponíveis e gravação de áudio conforme suporte. Voz no navegador depende de permissões, HTTPS e implementação do dispositivo, podendo envolver serviço externo do próprio navegador. Áudio enviado ao servidor segue o caminho de transcrição configurado e tem limites de formato/tamanho.

Vídeos podem ser locais ou referências externas, incluindo YouTube. A reprodução externa depende do provedor, incorporação permitida e conectividade. Progresso é registrado em `biblioteca-evento`; avaliação exige conclusão. Não existe integração documentada de publicação automática no YouTube.

## Leitor de fichas e XLSX

No botão **Ler e preencher ficha**, o JavaScript usa **PDF.js** para extrair o texto do PDF por página, agrupando trechos pela posição das linhas e colunas. O navegador envia a ficha e o texto para a rota PHP `modelos/analisar-ficha`. O PHP usa regras e padrões de texto para sugerir campos como motor, potência, torque, PBT, PBTC e entre-eixos, com trecho de origem e indicação de confiança. No modo local, essa etapa não chama API de IA. PDF digitalizado sem texto selecionável pode exigir modo pago ou OCR separado. O leitor não grava o modelo automaticamente: o usuário revisa as sugestões, escolhe o que aplicar e salva o cadastro.

XLSX usa ZIP/XML no PHP, sem depender do Microsoft Excel no servidor. As listas de referências ajudam o preenchimento, mas o servidor deve validar as relações e permissões independentemente do conteúdo da planilha.

## Dependências externas de interface

Bootstrap Icons é carregado por CDN. Outros recursos importados pela interface, como PDF.js, também devem ser conferidos nos scripts de entrada. A frase antiga “sem dependências externas” não significa operação totalmente offline. Falhas de CDN podem prejudicar ícones/leitura mesmo com PHP funcionando.

## Catálogo e checagem periódica

Há três fluxos diferentes: **descoberta e curadoria de novidades**, **download e extração em lote** e **preenchimento de um cadastro pela interface**. O terceiro é o leitor PHP/JavaScript acima. Ele não percorre os sites das montadoras.

### Auditoria agendada no Codex

A checagem a cada dez dias é uma automação do Codex. A tarefa consulta fontes públicas oficiais, compara os achados com o inventário, os arquivos e as migrations do projeto e propõe as diferenças verificáveis. Esse inventário local não garante que a base publicada esteja idêntica. Quando há novidade confirmada, a saída pode ser uma migration idempotente, as referências oficiais e um relatório de pendências, com validação local quando possível. Se nada material mudou, não há motivo para gerar uma carga nova.

O Codex **não** é um coletor Python único instalado na HostGator. O workflow de deploy inspecionado não agenda a auditoria nem aplica SQL. Outro desenvolvedor deve conferir o agendamento na ferramenta responsável e, para publicar os dados, seguir o processo de importação controlada ou usar a interface do sistema com as permissões necessárias.

Regras de curadoria: usar fontes públicas oficiais; conferir país, ano, modelo e variante; distinguir homologação, anúncio e venda; guardar URL e data da consulta; copiar mídia apenas quando seu uso no catálogo for permitido. Comunicado de imprensa não é ficha técnica. Não pesquisar/cadastrar vans VWCO enquanto essa restrição do projeto permanecer. Não conectar nem escrever diretamente no banco publicado pela rotina de auditoria.

### Scripts Python já existentes

| Script | O que faz | O que não faz |
| --- | --- | --- |
| [`sync_mercedes_technical_catalog.py`](../../scripts/sync_mercedes_technical_catalog.py) | Parte de páginas conhecidas de caminhões e ônibus Mercedes-Benz, encontra páginas de produtos e links públicos de fichas, baixa PDFs oficiais, extrai campos e produz um manifesto e uma migration para revisão. | Não procura modelos nas 12 marcas, não envia formulários comerciais e não publica no banco. |
| [`download_official_model_sheets.py`](../../scripts/download_official_model_sheets.py) | Lê um inventário com URLs já identificadas, baixa PDFs dos domínios previstos uma vez por URL e gera um manifesto. | Não descobre sozinho novos modelos nem percorre o site de cada fabricante. |
| [`extract_model_spec_sheets.py`](../../scripts/extract_model_spec_sheets.py) | Lê as fichas vinculadas ao inventário, procura trechos associados a PBT, PBTC, CMT, redução, entre-eixos, emissões e tração e gera saídas de auditoria. | Não aprova o pareamento entre ficha e versão, não é OCR e não grava o catálogo. |

### Bibliotecas usadas na coleta e na extração

| Biblioteca ou ferramenta | Papel |
| --- | --- |
| `urllib.request` | Faz solicitações HTTP e baixa páginas e PDFs. |
| `urllib.parse` | Resolve ou separa os componentes das URLs e ajuda a conferir se o domínio está na lista permitida. |
| `lxml.html` | Interpreta o HTML do site Mercedes-Benz para localizar links e dados nas páginas públicas. |
| `pypdf` (`PdfReader`) | Extrai o texto dos PDFs; não lê texto que só existe como imagem. |
| `re` | Expressões regulares identificam rótulos e valores: por exemplo, **PBT** não deve ser confundido com **PBTC** ou **CMT**. |
| `hashlib` | Usa SHA-256 para identificar conteúdo duplicado no coletor Mercedes-Benz. No downloader baseado em inventário, também gera identificadores a partir da URL. |
| `pathlib`, `json` e `csv` | Organizam arquivos locais e saídas rastreáveis, como manifestos e tabelas de auditoria. |
| `pdftotext` (opcional) | Executável externo que o extrator em lote pode chamar via `subprocess` quando um caminho é fornecido. Não é biblioteca Python nem OCR. |

`lxml` e `pypdf` são dependências externas; instale por `python -m pip install lxml pypdf` no ambiente em que o coletor vai rodar. O restante da lista Python pertence à biblioteca padrão. O coletor Mercedes-Benz não usa Selenium, BeautifulSoup nem API de IA para ler as páginas. Consulte [como executar o coletor](../sincronizacao-mercedes.md) e o [guia do leitor dentro do site](../LEITOR_FICHAS_TECNICAS.md).

### É possível substituir a auditoria do Codex por Python?

**Sim, para etapas repetíveis.** Um processo Python separado pode consultar páginas e catálogos oficiais conhecidos, detectar documentos novos ou alterados, extrair texto, aplicar regras por fabricante, comparar com um inventário de referência e produzir um relatório ou uma migration proposta. Isso pode ser agendado em um executor próprio, sem credenciais de produção. Esse processo multimarcas completo ainda não está implementado.

O custo principal é manter **um coletor por fonte**: os sites podem mudar de estrutura, exigir navegação dinâmica ou publicar vários mercados e variantes na mesma página. A extração de texto também não resolve, por si só, a decisão de que uma ficha pertence à variante certa, de que uma foto pode ser reutilizada ou de que um preço anunciado é preço oficial à vista de um zero km. Nesses casos, o programa deve deixar a entrada **pendente**, com fonte e motivo, em vez de adivinhar ou publicar.

Evolução recomendada: usar o coletor Mercedes-Benz como piloto; ampliar fabricante por fabricante; guardar URL, data, mercado, variante e hash do arquivo; comparar versões sem sobrescrever curadoria; guardar uma fila de exceções e validar com amostras reais; só então configurar uma rotina recorrente. Python faz a triagem e a coleta; a equipe ou o Codex revisa casos ambíguos. A publicação continua separada. O uso de uma API de IA para exceções seria opcional, não pré-requisito.

## Integrações propostas

RIO, planos Basic/Pro/Premium, cobrança recorrente e integração direta com fábrica/concessionária por API são possibilidades de produto, não conectores implementados pelo código atual. Existem limites e perfis que podem apoiar uma evolução comercial, mas não representam um sistema completo de assinaturas.

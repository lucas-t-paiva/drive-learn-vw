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

O texto do PDF é extraído no navegador com PDF.js e enviado à rota de análise. Regras locais sugerem campos. PDF digitalizado sem texto selecionável pode exigir modo pago/fluxo próprio; não há OCR gratuito de servidor garantido. O leitor não grava o modelo automaticamente.

XLSX usa ZIP/XML no PHP, sem depender do Microsoft Excel no servidor. As listas de referências ajudam o preenchimento, mas o servidor deve validar as relações e permissões independentemente do conteúdo da planilha.

## Dependências externas de interface

Bootstrap Icons é carregado por CDN. Outros recursos importados pela interface, como PDF.js, também devem ser conferidos nos scripts de entrada. A frase antiga “sem dependências externas” não significa operação totalmente offline. Falhas de CDN podem prejudicar ícones/leitura mesmo com PHP funcionando.

## Catálogo e checagem periódica

`scripts/` contém coletores, downloads, extração e geração de cargas datadas. Scripts históricos não são necessariamente um sincronizador universal e podem depender de Python, bibliotecas e formatos específicos dos fabricantes.

A auditoria solicitada a cada dez dias pertence ao fluxo de automação do agente que faz pesquisa e entrega arquivos/SQL. Não há agendamento periódico de catálogo no workflow de deploy inspecionado, nem cron de HostGator confirmado pelo código. Outro desenvolvedor precisa verificar separadamente o agendamento ativo na ferramenta responsável.

Regras de curadoria: fontes públicas oficiais; distinguir país, homologação, anúncio e disponibilidade comercial; guardar URL/data; baixar mídia apenas quando o uso permitido estiver verificado. Não pesquisar/cadastrar vans VWCO enquanto essa restrição do projeto permanecer. Nunca converter pesquisa em alteração direta do banco publicado sem aprovação/importação controlada.

## Integrações propostas

RIO, planos Basic/Pro/Premium, cobrança recorrente e integração direta com fábrica/concessionária por API são possibilidades de produto, não conectores implementados pelo código atual. Existem limites e perfis que podem apoiar uma evolução comercial, mas não representam um sistema completo de assinaturas.

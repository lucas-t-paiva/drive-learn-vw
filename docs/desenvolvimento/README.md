# Documentação de desenvolvimento do Drive Learn

Ponto de entrada para quem assumirá a manutenção. Referência: código local de 27/11/2026. Não pressupõe que todas as migrations e correções já tenham sido publicadas.

## Ordem de leitura

1. [Arquitetura e tecnologias da plataforma](ARQUITETURA.md).
2. [Ambiente e configuração](AMBIENTE_E_CONFIGURACAO.md).
3. [Módulos e rotas](MODULOS_E_ROTAS.md).
4. [Banco e migrations](BANCO_DE_DADOS.md).
5. [Segurança e acesso](SEGURANCA_E_ACESSO.md).
6. [Integrações](INTEGRACOES.md), incluindo [auditoria do Codex, scripts Python e bibliotecas](INTEGRACOES.md#catálogo-e-checagem-periódica).
7. [Publicação e operação](PUBLICACAO_E_OPERACAO.md).
8. [Testes e homologação](TESTES_E_HOMOLOGACAO.md).
9. [Convenções de manutenção](CONVENCOES_E_MANUTENCAO.md).

## Encontrar uma alteração

Localize a rota em `public/index.php`, o recurso e módulo em `app/`, depois a view em `views/pages/`. Confira também os atributos `data-*` usados no JavaScript e a ordem do CSS em `views/layout/header.php`. Alguns endpoints encerram a requisição antes do mapa de páginas.

Cada alteração deve atualizar o guia correspondente, incluir migration quando necessário e registrar os testes realizados. Não existe geração automática desta documentação.

## Próximas etapas propostas

- [Veículos vinculados a setores e pessoas](PROPOSTA_VEICULOS_POR_SETOR.md): cadastro de unidades de teste, seleção simplificada no relato, equipes acompanhantes e notificações. Apenas planejamento; implementação pendente de autorização.

## Histórico de documentação

Documentos anteriores em `docs/` permanecem como histórico. Consulte [benchmark](../BENCHMARK_INTELIGENCIA_PRODUTO.md), [leitor de fichas](../LEITOR_FICHAS_TECNICAS.md), [assistente](../CONFIGURACAO_ASSISTENTE_IA.md), [SMTP](../RECUPERACAO_DE_SENHA_GMAIL.md) e [auditoria](../auditoria-tecnica-2026-11-27.txt). Uma descrição histórica não substitui o contrato atual do código. Propostas comerciais e pesquisas não comprovam implementação de uma integração.

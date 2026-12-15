# Proposta de veículos vinculados a setores e pessoas

Status: planejamento para desenvolvimento futuro. Implementação depende de autorização do usuário. Nenhuma migration, tela, permissão ou automação foi criada nesta etapa.

## Objetivo

Permitir que áreas como Durabilidade, Field Test, Qualidade e Engenharia do Cliente mantenham veículos identificados individualmente, com responsáveis e motoristas. Ao reportar uma falha ou sugerir melhoria, a pessoa seleciona o veículo autorizado e não precisa informar novamente marca, família e modelo. O relato entra no Service Desk, notifica os responsáveis e pode ser transferido ou acompanhado por outras equipes.

## O que já existe

Verificação no código local em 07/12/2026; não implica conferência de vínculos ativos no banco publicado.

| Recurso | Situação atual |
| --- | --- |
| Empresa e setor | Setores possuem organização, descrição, e-mail e situação ativa. |
| Pessoa e setor | `usuario_setores` aceita múltiplos setores, setor principal e vínculo ativo. A tela Setores permite vincular e desvincular integrantes. |
| Frota | `frotas` organiza composição da frota do cliente, com quantidade, marca, família, modelo e nome livre; não representa adequadamente cada unidade de teste e seus responsáveis. |
| Chamado | `service_reports` registra marca/família/modelo, categoria, setor responsável, pessoa responsável, prioridade, SLA, mensagens, histórico e anexos. |
| Acesso | `service_desk_access_clause()` aplica escopo por perfil, autor e empresa. Ser integrante de um setor não libera automaticamente todos os seus tickets. |
| E-mail | Há infraestrutura SMTP para recuperação de senha e solicitações de acesso. O fluxo de criação de relato não envia a notificação de veículo/equipe proposta aqui. |

Referências: `app/sectors_module.php`, `app/fleet_module.php`, `app/service_desk_module.php`, `app/password_reset_module.php` e migrations 017, 023 e 024.

## Conceitos que não devem ser misturados

- **Modelo de catálogo:** produto genérico, por exemplo Constellation 33.460 6x4.
- **Veículo operacional:** unidade física, por exemplo DUR-023, com nome de teste, identificação e pessoas vinculadas.
- **Setor do veículo e setor de origem do relato:** contexto operacional; não são alterados ao transferir um ticket.
- **Setor de atendimento:** equipe que deve conduzir a resolução; há somente um setor principal de atendimento por vez.
- **Equipes acompanhantes:** consultam e colaboram conforme permissão explícita, sem assumir a propriedade ou o SLA do chamado.
- **Responsável pelo veículo:** contato técnico/gestor da unidade; não vira automaticamente o técnico responsável por resolver todos os tickets.

## Cadastro proposto

### Veículos operacionais

Área própria de cadastro, distinta da composição de frota por quantidade. Uma unidade por registro. Campos recomendados:

- Empresa proprietária do registro e código interno único nessa empresa, obrigatório.
- Nome/apelido de teste, obrigatório; não usado como chave de identificação.
- Marca, família, modelo e segmento, com validação da hierarquia do catálogo.
- Chassi/VIN e placa opcionais, com normalização e validação de duplicidade quando preenchidos; protótipos podem não ter identificação definitiva.
- Situação: ativo, indisponível ou encerrado; observações e imagem opcional.
- Um ou mais setores vinculados, com um setor principal para referência.
- Uma ou mais pessoas vinculadas, com função: motorista, responsável técnico, gestor ou acompanhante. Definir titular principal e substitutos para encaminhamento.
- Vigência inicial/final dos vínculos; não apagar o histórico quando o veículo mudar de área ou de motorista.

Veículos de teste ainda sem modelo comercial podem usar identificação provisória aprovada. Não criar um produto fictício no catálogo apenas para cadastrar um protótipo. A abertura do ticket deve indicar explicitamente que o modelo é provisório.

### Configuração do setor

Adicionar a opção **Habilitar relatos de veículos vinculados a este setor**. Ela habilita o fluxo, mas não substitui as permissões de criar e visualizar chamados. Desmarcar não exclui veículos, vínculos ou tickets existentes. O caminho atual por veículo de catálogo ou sistema deve continuar disponível conforme a política da organização.

### Pessoa e setor

Reutilizar `usuario_setores`; não duplicar esse cadastro. Para um motorista temporário, registrar o vínculo com vigência e aprovação do gestor autorizado. Selecionar um veículo não deve vincular automaticamente a pessoa ao setor: isso poderia conceder acesso indevido. O fluxo administrativo pode sugerir o vínculo, exigindo confirmação autorizada.

## Experiência de abertura

No assistente e na tela de criação do Service Desk:

1. Escolher Reportar uma falha ou Sugerir uma melhoria.
2. Escolher Veículo da minha área, Outro veículo ou Sistema, conforme o contexto permitido.
3. Em Veículo da minha área, mostrar apenas unidades ativas autorizadas. Se houver várias áreas, permitir filtrar por setor; sempre oferecer busca por código/nome e identificação permitida.
4. Ao selecionar a unidade, apresentar cartão com código, nome, marca, família, modelo e responsáveis. Campos técnicos são preenchidos pelo cadastro, não pela interpretação da IA.
5. Descrever o problema, incluir anexos e confirmar. Permitir corrigir a seleção antes de enviar.
6. Criar o protocolo e registrar o contexto do veículo, da pessoa e do setor de origem. Notificar os destinatários autorizados após a confirmação do salvamento.

Com um único veículo, pode-se sugeri-lo, mas não escolhê-lo silenciosamente. Sem veículos disponíveis, explicar a ausência e manter as alternativas autorizadas. Áudio e texto podem localizar candidatos, porém uma correspondência ambígua exige confirmação. Os dados estruturados devem funcionar em modo local, híbrido ou OpenAI.

Rascunhos preservam a unidade escolhida, mas exigem nova validação de acesso e situação ao enviar. Nunca confiar apenas nos IDs recebidos do navegador ou no estado antigo da conversa.

## Acesso e confidencialidade

A autorização combina empresa ativa, perfil, permissão de módulo e vínculo válido. O check do setor sozinho não concede acesso. Não permitir vínculos entre empresas distintas sem um compartilhamento explícito, aprovado e auditável.

Proposta de visibilidade dos veículos: unidades dos setores habilitados da pessoa, mais unidades diretamente atribuídas a ela, sempre dentro do escopo autorizado da empresa. Aplicar a mesma regra nas listas, downloads, relatórios, pesquisa livre e endpoints do assistente. Oferecer restrição adicional por veículo para protótipos confidenciais; não presumir que todo integrante do setor possa ver qualquer teste.

Manter, por padrão, as regras atuais de visualização de tickets. Responsáveis de área, atendentes e acompanhantes precisarão de permissões específicas de visualização/colaboração dos tickets atribuídos; não transformar todos os colaboradores em gestores. Master continua com administração global; os demais perfis não ganham edição, exclusão, transferência ou acesso ampliado implicitamente.

Desvincular um motorista impede novos relatos daquele veículo quando ele perder todas as formas de acesso. Isso não apaga sua autoria nem o ticket existente; o acesso posterior ao histórico segue a política explícita do Service Desk. Um e-mail nunca concede permissão por si só.

## Triagem e colaboração

O ticket guarda separadamente veículo e setor de origem, classificação atual, setor principal de atendimento, pessoa atendente e equipes acompanhantes. Recomenda-se uma fila inicial configurável por setor, com triagem central como fallback. O responsável do veículo recebe ciência; não precisa ser o destinatário técnico final de uma falha de componente.

Recategorizar tópico, trocar prioridade, transferir responsabilidade e adicionar acompanhante são ações distintas. Cada uma exige permissão e registra autor, data, motivo e valores anteriores/novos. Transferir não apaga comentários, anexos, origem ou participantes, e não reinicia automaticamente os SLAs. Eventuais mudanças de prazo seguem a política de prioridade e ficam justificadas no histórico.

Comentários internos e respostas ao solicitante precisam ter visibilidade distinta. Equipes acompanhantes não podem transferir, encerrar ou visualizar notas restritas sem permissão adicional. Toda inclusão de equipe deve revalidar o escopo e evitar vazar informações de outros setores/clientes.

## Notificações

Eventos previstos: abertura, atribuição/transferência, inclusão para acompanhamento, comentário com menção, solução proposta e conclusão. O evento de abertura deve comunicar os responsáveis vigentes do veículo e a fila principal; o autor pode receber confirmação.

Usar o SMTP já configurado, com serviço genérico reutilizável, sem acoplar tickets ao fluxo de recuperação de senha. Gravar uma fila de notificações na mesma transação do ticket e enviar por processamento posterior. Falha de SMTP não pode perder o ticket nem apresentar a abertura como falha.

Destinatários ativos e autorizados, e-mails deduplicados e preferências por evento. Registrar tentativas, erro, envio e chave única por evento/destinatário para evitar duplicatas em reenvios. E-mail leva resumo mínimo e link autenticado; não anexar automaticamente fotos ou informações confidenciais do teste. Sem responsável elegível, encaminhar à triagem e registrar pendência visível, sem bloquear o relato.

## Modelo de dados conceitual

Nomes sugeridos, ainda não contratados como schema:

| Entidade | Finalidade |
| --- | --- |
| `veiculos_operacionais` | Identidade da unidade, empresa, catálogo e situação. |
| `veiculo_setores` | Associação entre unidade e setores, com vigência e principal. |
| `veiculo_usuarios` | Pessoas, funções, vigência e referência técnica da unidade. |
| `usuario_setores` existente | Vínculo organizacional da pessoa; avaliar extensão para vigência sem quebrar cadastros atuais. |
| Extensão de `service_reports` | Unidade operacional, setor de origem e snapshot do contexto na abertura. Manter marca/família/modelo existentes. |
| `service_report_setores` | Equipes acompanhantes, papel, autor do convite e datas de entrada/saída. Setor principal segue no campo atual. |
| `notificacao_outbox` | Evento, destinatário, estado de envio, tentativas e idempotência. |

Usar desativação e vigência em entidades vinculadas ao histórico. Dados atuais do veículo não devem reescrever tickets antigos: guardar snapshot do código, nome, identificação permitida, classificação do catálogo, setor de origem e responsáveis na abertura. Não copiar indiscriminadamente dados pessoais.

## Compatibilidade e implantação futura

1. Confirmar a política de sigilo e os perfis que podem cadastrar unidades, gerir vínculos e receber ciência.
2. Fazer backup e conciliar produção; criar migration incremental compatível com MySQL 5.7 da hospedagem, idempotente e testada fora da produção.
3. Criar cadastros e vínculos, com selects pesquisáveis, filtros dinâmicos, paginação e erros mantendo o modal aberto.
4. Integrar o seletor nos dois canais de abertura e preservar o fluxo atual.
5. Implantar participantes, roteamento, histórico e notificações com reenvio seguro.
6. Homologar piloto com Durabilidade e poucos veículos antes de habilitar outras áreas.

Não converter automaticamente uma linha de frota com quantidade em várias unidades físicas, nem redistribuir tickets antigos pelo setor atual da pessoa. A ativação inicial deve ser controlada por organização/setor.

## Critérios de aceite

- Motorista de Durabilidade encontra sua unidade pelo apelido/código e abre relato sem repetir marca/família/modelo.
- Uma unidade pode ter múltiplas áreas e pessoas sem duplicação do veículo.
- Uma unidade 4x4 não é confundida com outra 4x2 do mesmo modelo.
- Usuário de outra empresa ou sem vínculo não acessa a unidade nem enviando seu ID diretamente.
- Novo integrante, substituto e vínculo expirado seguem a vigência e as permissões definidas.
- Relato confirmado cria um único ticket e uma única notificação por destinatário/evento, mesmo com tentativas repetidas.
- Falha de e-mail mantém o ticket salvo e permite reprocessar a notificação.
- Transferência mantém setor de origem, responsável do veículo e histórico; acompanhantes não viram atendentes automaticamente.
- Mudança posterior do nome, do responsável ou do setor da unidade não altera o snapshot do ticket antigo.
- Uploads, rascunhos, comentários e conclusão funcionam nos dois canais e no modo local, sem depender de API paga.

## Decisões a confirmar antes de desenvolver

Visibilidade por setor ou restrição adicional por unidade; quem gerencia vínculos temporários; quais responsáveis recebem e-mail por evento; regra de triagem por área/categoria; sigilo das notas internas; campos obrigatórios para protótipos; e eventual compartilhamento controlado entre VWCO, concessionária e cliente. As recomendações acima são a base para essa validação, não permissões já concedidas.

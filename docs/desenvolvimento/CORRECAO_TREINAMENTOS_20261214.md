# Correção de reprodução e avaliação dos treinamentos

Data: 14/12/2026. Sem alteração de banco ou nova migration.

- A view da biblioteca passa o endereço gerado por `url('biblioteca-evento')` ao player. Não montar esse endpoint relativamente à URL atual: `/biblioteca/` poderia produzir uma rota aninhada incorreta.
- Reprodução e avaliação ficam em `public/assets/js/library-player.js`. `app.js` mantém os filtros, sem um segundo controlador de reprodução.
- Cada abertura tem estado próprio. Respostas atrasadas, timers e eventos de um player anterior não podem alterar o treinamento atual. O progresso ao fechar é enviado com os IDs capturados do vídeo anterior.
- Progresso só marca o card como concluído após confirmação do servidor. O selo Já assistido é atualizado em todos os botões do mesmo vídeo e a consulta existente ao banco preserva a indicação ao recarregar.
- A avaliação é liberada sem apagar textos já digitados em eventos posteriores de progresso. Falhas de sessão têm tratamento próprio, com renovação de token apenas para o mesmo usuário; falhas de JSON incluem o status HTTP em vez de uma mensagem genérica.
- O modal usa uma única área de rolagem, sem encolher o player sobre o formulário. Em telas estreitas, avaliação e descrição ficam empilhadas; botões das estrelas têm área de toque de 44 px.

Validação: sintaxe PHP/JavaScript e regressão Playwright com respostas simuladas em 1440×900, 1366×768, 768×1024, 390×844 e 844×390. Conferidos troca de vídeo, resposta tardia de progresso, conclusão, selo, envio de avaliação com os IDs corretos e ausência de transbordamento horizontal. Não houve envio de avaliação ou gravação de progresso no banco publicado. Homologar também com vídeo real e YouTube na hospedagem após publicar os arquivos.

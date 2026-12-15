# Referências FIPE sem API de terceiros

Consulta documental: 14/12/2026. A [FIPE](https://fipe.org.br/pt-br/indices/veiculos) publica preços médios do mercado brasileiro por versão, ano-modelo e mês de referência. Não é um valor garantido de compra, não é preço da fabricante e não constitui cobertura mundial. Nem todos os modelos/configurações do catálogo têm correspondência ou preço zero km disponível.

## Implantação

Importar a migration 050 após backup e publicar os arquivos de código. A tabela `modelo_fipe_consultas` guarda valores usado/zero km, ano-modelo do usado, código, descrição exata, combustível, referência mensal, data de consulta, fonte, observações e revisor. Nenhum preço é inserido pela migration. Código e versão FIPE devem ser conferidos, não inferidos por potência ou semelhança textual.

## Operação no catálogo

Somente Master registra/importa referências. No Catálogo Técnico, o painel de revisão mensal oferece a consulta oficial, cadastro manual e download da fila CSV. A fila é calculada com todos os modelos atuais, inclusive inativos; novos cadastros entram automaticamente. Ausência de registro no mês atual é pendência, não ausência comprovada de preço.

Consultar modelo a modelo na fonte oficial. Registrar separadamente o ano-modelo usado e a opção Zero KM, quando publicada. Preservar na observação o código de autenticação ou a evidência do resultado. Se não houver correspondência exata, documentar o motivo e marcar Sem correspondência. Não substituir um modelo 6x4 por um 6x2, ou chassi por veículo encarroçado. Não inserir valores fictícios ou preços de fornecedores, anúncios e tabelas estrangeiras como FIPE.

O formulário manual solicita revisão explícita. O CSV baixado possui ID e slug: preservar ambos. Preencher descrição exata, código, combustível, mês (AAAA-MM), data (AAAA-MM-DD) e valores positivos em 700000.00 ou 700.000,00. Deixar o valor ausente vazio; nunca usar zero. Alterar a situação para consultado ou sem_correspondencia apenas nas linhas revisadas. Linhas pendentes são ignoradas pelo importador. No CSV, os números de exemplo deste texto não devem ser cadastrados como valores reais.

Lotes de até 2 MB/1.000 linhas, separados por ponto e vírgula, UTF-8. O lote inteiro é validado antes da gravação e gravado em transação. ID e slug divergentes, datas futuras e URLs de fornecedores são recusados. Reimportação idêntica não duplica registros. Uma correção é uma nova consulta; o histórico anterior é preservado.

## Exibição

Cards mostram o usado com ano-modelo e o zero km separadamente, mês da tabela e data de consulta. O preço da fabricante permanece em menor destaque, com sua própria fonte/data. Comparador e exportações incluem os metadados FIPE. A seleção de exibição usa a referência mais recente e, havendo vários anos no mês, o maior ano-modelo; o ano é sempre exibido. Valores só aparecem se esse registro estiver conferido. Uma revisão posterior pendente ou sem correspondência não deixa um preço anterior incorreto exposto como válido. Ausência de zero km nessa consulta não é preenchida com uma referência antiga.

Referências de meses anteriores permanecem identificadas como anteriores; não são apresentadas como atuais. O fechamento de uma pendência como Sem correspondência vale para aquela revisão mensal, não para todas as futuras. Os modelos do catálogo não são renomeados nem recriados por causa do vínculo FIPE.

## Pesquisa e limitações

A consulta pública oficial foi acessada pelo navegador em 14/12/2026, sem API de fornecedores ou endpoints não documentados. A página também oferece contratação da tabela completa; não houve contratação. A fila não está encerrada: exige consultas individuais e/ou uploads revisados, sem promessa de cobertura total.

### Primeira consulta verificada: Meteor Ultra

VOLKSWAGEN, **Meteor 29.540 6x4 Ultra 2p (E6)**, código **515211-9**, Diesel, referência **dezembro/2026**:

- Zero KM: **R$ 909.856,00**. [Consulta oficial](https://veiculos.fipe.org.br?caminhao/volkswagen/12-2026/515211-9/32000/d/cfq3t9003ktj1g0), autenticação `cfq3t9003ktj1g0`.
- Ano-modelo **2027**: **R$ 772.467,00**. [Consulta oficial](https://veiculos.fipe.org.br?caminhao/volkswagen/12-2026/515211-9/2027/d/8j05f6sk8bd5h), autenticação `8j05f6sk8bd5h`.

O seletor dessa versão apresentou somente Zero KM e 2027 nesta consulta. **Não registrar esse preço como ano-modelo 2026.** Consulta exibida pelo site: 14/12/2026 às 12:27. Valores documentados, ainda não importados no banco: vincular à versão exata do catálogo e ao revisor Master usando a fila atualizada. Não utilizar o preço zero km como preço oficial de venda da fabricante.

A rotina de 10 dias pode revisar pendências, mas FIPE tem referência mensal. Antes de importar, baixar fila atualizada da produção: o dump de 07/12 não substitui os cadastros feitos depois pelo usuário. Não conectar automaticamente ao banco da HostGator.

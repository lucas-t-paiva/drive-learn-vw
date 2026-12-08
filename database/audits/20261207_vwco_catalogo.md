# Revisão VWCO — 07/12/2026

## Escopo e fontes

Foram consultadas as oito listagens públicas completas (parâmetro `cards=100`): e-Delivery, Delivery, Constellation, Meteor, Volksbus Escolar, Rural, Urbano e Fretamento/Rodoviário. Não foram consultadas vans. A relação retornou 53 IDs de produto: 2 e-Delivery, 6 Delivery, 20 Constellation, 3 Meteor e 22 Volksbus. Isso não significa 53 lançamentos: inclui veículos já conhecidos e aplicações diferentes.

As páginas de entrada são [caminhões](https://www.vwco.com.br/caminhoes) e [ônibus](https://www.vwco.com.br/onibus). Os cards são carregados por `/trucks/cards` e `/bus/cards`, separadamente do HTML inicial. Os links de ficha foram seguidos exclusivamente a partir das páginas oficiais para o CDN público indicado pela fabricante.

## Revisão após recebimento da exportação de produção

A exportação de 07/12/2026 foi conciliada antes da liberação da migration. Das 53 páginas oficiais, 45 correspondem a registros existentes e oito precisam de cadastro. A identificação ampla por nome foi substituída por correspondência explícita de slug e marca. Consulte a [conciliação de produção](20261207_conciliacao_producao.md). Use somente a versão revisada da 049.

## Entrega

- A migration `20261207_049_vwco_catalogo_fichas.sql` insere os modelos ausentes, acrescenta ficha quando não existe e complementa campos vazios. A ficha anterior é preservada; a nova referência fica no manifesto e em `vwco_auditoria_20261207.ficha_vwco_20261207`. Não exclui modelos antigos ou altera imagens, permissões e dados técnicos já preenchidos.
- Nomes equivalentes com pontuação, ordem da palavra Ultra e tração foram tratados para reutilizar os Meteor existentes. O Delivery 11.180 4x4 permanece separado do 4x2.
- Aplicações Volksbus com nome comercial igual em Urbano e Fretamento/Rodoviário são vinculadas aos registros distintos de produção, preservando nome e família originais. Isso evita sobrescrever, por exemplo, PBT de 16 t com 17 t.
- O manifesto `20261207_vwco_manifesto.json` guarda ID, página, rótulos publicados, URL dos documentos, SHA-256, número de páginas e texto das duas primeiras páginas. Foram encontrados 100 vínculos de documentos, correspondentes a 60 PDFs diferentes, incluindo manuais e materiais complementares. Somente fichas técnicas identificadas são vinculadas como `ficha_tecnica`; um manual de implementação não substitui a ficha.

## Cuidados com os valores

O site pode trazer divergências ou rótulos duplicados. A página do Meteor 28.500 Ultra anuncia 500 cv no texto comercial, mas informa 490 cv líquidos na tabela e na ficha. Essa distinção não é arredondada silenciosamente. Os valores existentes são preservados, e os resumos atuais da página permanecem no JSON de especificações com a fonte.

A ficha do Volksbus 22.260 informa 260 cv e 950 Nm, enquanto o resumo HTML apresenta 315 cv e 1.200 Nm. Para campos vazios, a extração usa o trecho explícito do PDF quando identificado. Não foi feita inferência de potência pelo nome. Rótulos de transmissão indevidamente repetidos como `Fabricante / Modelo` na página não são interpretados como motor.

O Constellation 27.320 6x4 (ID 257) não apresentou PDF na página consultada. Não foi inventado anexo. Fichas compartilhadas entre configurações são mantidas como documentos compartilhados, sem atribuir valores de uma coluna a outra. Entre-eixos, pesos opcionais e outras tabelas multicoluna não foram transcritos automaticamente nesta rodada.

## Publicação

Importe a 049 após as migrations anteriores. Publique os PDFs `vwco-20261207-*` referenciados no SQL nos mesmos caminhos em `public/assets/documents/modelos/`. O banco da HostGator não foi conectado ou alterado. Não há mudança de PHP, JavaScript ou CSS nesta revisão. O SQL foi preparado para MySQL/MariaDB sem collation implícita entre nomes; reimporte apenas após backup.

-- SINOTRUK Brasil: marcas SITRAK e HOWO; consulta de 02/12/2026.
-- SQL de importação manual. Não concede vínculo de marca a nenhum usuário.
-- Tabelas técnicas em HTML são abertas na fonte; não há cópia do site nem de imagens.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @st_root='https://www.sinotruk.com.br/modelo/';
SET @st_diesel_news='https://www.sinotruk.com.br/noticia/sitrak-a-diesel-potencia-e-configuracoes-para-o-transporte-rodoviario';
SET @st_zf='ZF Gen2 TraXon 12TX2661 TD automatizada, 12 marchas';
SET @st_diesel=JSON_OBJECT('tipo_carroceria','Caminhão-trator','energia','Diesel','modelo_cabine','C7H-E','emissoes','Euro VI','mercado','Rodoviário');
SET @st_62=JSON_MERGE_PATCH(@st_diesel,JSON_OBJECT('configuracao','6x2','pbt_legal','23.000 kg (referência)','pbt_tecnico','25.000 kg','cmt','80.000 kg','entre_eixos','3.400','comprimento','7.270 mm','largura','2.508 mm','altura','3.980 mm','tanque_combustivel','2 × 550 L'));
SET @st_64=JSON_MERGE_PATCH(@st_diesel,JSON_OBJECT('configuracao','6x4','pbt_legal','23.000 kg (referência)','pbt_tecnico','28.000 kg','entre_eixos','3.400','comprimento','7.270 mm','largura','2.508 mm','altura','3.980 mm','tanque_combustivel','2 × 550 L','observacao_fonte','CMT em divergência: a tabela informa 100 t e o destaque, 80 t. Confirmar com o fabricante.'));
SET @st_gas=JSON_OBJECT('tipo_carroceria','Caminhão-trator','modelo_cabine','C7H-E','emissoes','Euro VI','mercado','Rodoviário','cilindrada','15 L','entre_eixos','3.800','pbt_legal','24.000 kg (referência)','comprimento','7.442 mm','largura','2.500 mm');
SET @st_gas62=JSON_MERGE_PATCH(@st_gas,JSON_OBJECT('configuracao','6x2','observacao_fonte','PBTC em divergência: 59,5 t na coluna da versão e até 57 t no destaque da página. Confirmar com o fabricante.'));
SET @st_gas64=JSON_MERGE_PATCH(@st_gas,JSON_OBJECT('configuracao','6x4','cmt','100.000 kg','observacao_fonte','PBTC em divergência: 75 t na coluna da versão e até 57 t no destaque da página. Confirmar com o fabricante.'));

DROP TEMPORARY TABLE IF EXISTS tmp_sinotruk_047;
CREATE TEMPORARY TABLE tmp_sinotruk_047 (
 marca_slug VARCHAR(120) NOT NULL,familia VARCHAR(100) NOT NULL,nome VARCHAR(120) NOT NULL,slug VARCHAR(140) PRIMARY KEY,
 motor VARCHAR(120),potencia VARCHAR(100),torque VARCHAR(100),transmissao VARCHAR(140),pbt VARCHAR(80),pbtc VARCHAR(100),reducao VARCHAR(160),
 specs LONGTEXT NOT NULL,fonte VARCHAR(700) NOT NULL,ficha_html TINYINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_sinotruk_047 VALUES
('sitrak','C7H','SITRAK C7H 400 T 4x2','sitrak-c7h-400-4x2',
 NULL,'400 cv',NULL,NULL,NULL,NULL,NULL,
 JSON_OBJECT('tipo_carroceria','Caminhão-trator','configuracao','4x2','energia','Diesel','mercado','Rodoviário','observacao_fonte','Variante listada no comunicado brasileiro; a ficha individual não foi localizada.'),@st_diesel_news,0),
('sitrak','C7H','SITRAK C7H 460 T 4x2','sitrak-c7h-460-4x2',
 'Sinotruk MC11.46-61(TD)','460 hp','2.200 Nm (máximo divulgado)',@st_zf,'16.000 kg','50.000 kg','3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_diesel,JSON_OBJECT('configuracao','4x2','cilindrada','11 L (nominal)','cmt','60.000 kg','entre_eixos','3.100','largura','2.500 mm','altura','3.600 mm','peso_ordem_marcha','7.300 kg','tanque_combustivel','600 L')),CONCAT(@st_root,'sitrak-c7h-460-4x2'),1),
('sitrak','C7H','SITRAK C7H 480 T 6x2','sitrak-c7h-480-6x2',
 'Sinotruk MC13.48-61(TD)','480 hp @ 1.800 rpm','2.400 Nm @ 1.000–1.400 rpm',@st_zf,'23.000 kg','58.500 kg','3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_62,JSON_OBJECT('cilindrada','12,419 L','potencia_nominal','356 kW @ 1.800 rpm','peso_ordem_marcha','8.120 kg')),CONCAT(@st_root,'sitrak-c7h-480-6x2'),1),
('sitrak','C7H','SITRAK C7H 530 T 6x2 Performance','sitrak-c7h-530-6x2-performance',
 'Weichai WP14T530E62','530 hp @ 1.800 rpm','2.500 Nm @ 850–1.400 rpm',@st_zf,'23.000 kg','58.500 kg','3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_62,JSON_OBJECT('cilindrada','13,54 L','potencia_nominal','390 kW @ 1.800 rpm','peso_ordem_marcha','8.400 kg')),CONCAT(@st_root,'sitrak-c7h-480-6x2'),1),
('sitrak','C7H','SITRAK C7H 540 T 6x4','sitrak-c7h-540-6x4',
 'Sinotruk MC13.54-61(TD)','540 hp @ 1.800 rpm','2.500 Nm @ 1.000–1.400 rpm',@st_zf,'23.000 kg','74.000 kg','3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_64,JSON_OBJECT('cilindrada','12,419 L','potencia_nominal','400 kW @ 1.800 rpm','peso_ordem_marcha','9.240 kg')),CONCAT(@st_root,'sitrak-c7h-540-6x4'),1),
('sitrak','C7H','SITRAK C7H 580 T 6x4 Performance','sitrak-c7h-580-6x4-performance',
 'Weichai WP14T580E62','580 hp @ 1.800 rpm','2.700 Nm @ 900–1.400 rpm','Sinotruk HW27716XACL, 16 marchas; opcional ZF TraXon 12TX2861 TO, 12 marchas','23.000 kg','74.000 kg','3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_64,JSON_OBJECT('cilindrada','13,54 L','potencia_nominal','426 kW @ 1.800 rpm','peso_ordem_marcha','9.520 kg')),CONCAT(@st_root,'sitrak-c7h-540-6x4'),1),
('sitrak','C7H','SITRAK C7H 530 T 6x2 GNV','sitrak-c7h-530-6x2-gnv',
 'Weichai WP15NG530E61','530 hp',NULL,@st_zf,'24.000 kg',NULL,'3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_gas62,JSON_OBJECT('energia','GNV','cmt','60.000 kg','tanque_combustivel','8 × 260 (unidade não indicada na tabela)','peso_ordem_marcha','9.300 kg')),CONCAT(@st_root,'sitrak-c7h-530-6x2-gnv'),1),
('sitrak','C7H','SITRAK C7H 530 T 6x2 GNL','sitrak-c7h-530-6x2-gnl',
 'Weichai WP15NG530E61','530 hp',NULL,@st_zf,'24.000 kg',NULL,'3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_gas62,JSON_OBJECT('energia','GNL','cmt','80.000 kg','tanque_combustivel','1.350 L (padrão); 1.500 ou 2.000 L opcionais','peso_ordem_marcha','8.800 kg')),CONCAT(@st_root,'sitrak-c7h-530-6x2-gnv'),1),
('sitrak','C7H','SITRAK C7H 560 T 6x4 GNV','sitrak-c7h-560-6x4-gnv',
 'Weichai WP15NG560E61','560 hp',NULL,@st_zf,'24.000 kg',NULL,'3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_gas64,JSON_OBJECT('energia','GNV','tanque_combustivel','8 × 260 (unidade não indicada na tabela)','peso_ordem_marcha','9.300 kg')),CONCAT(@st_root,'sitrak-c7h-530-6x2-gnv'),1),
('sitrak','C7H','SITRAK C7H 560 T 6x4 GNL','sitrak-c7h-560-6x4-gnl',
 'Weichai WP15NG560E61','560 hp',NULL,@st_zf,'24.000 kg',NULL,'3,08:1 (padrão)',
 JSON_MERGE_PATCH(@st_gas64,JSON_OBJECT('energia','GNL','tanque_combustivel','1.350 L (padrão); 1.500 ou 2.000 L opcionais','peso_ordem_marcha','8.800 kg')),CONCAT(@st_root,'sitrak-c7h-530-6x2-gnv'),1),
('sitrak','C7H','SITRAK C7H EV 6x4 T','sitrak-c7h-ev-6x4-t',
 'TZ388XS-ZQV13','330 kW nominal / 520 kW de pico','1.500 Nm nominal / 3.000 Nm de pico','HW19709XA, 8 marchas + HW70 PTO','24.000 kg','75.000 kg','5,29:1 (padrão)',
 JSON_OBJECT('tipo_carroceria','Caminhão-trator','configuracao','6x4','energia','100% elétrico','modelo_cabine','C7H-E','mercado','Rodoviário','pbt_legal','24.000 kg (referência)','pbt_tecnico','28.000 kg','bateria','CATL 600,92 kWh; 618,24 V','carregamento','Troca rápida de bateria disponível','entre_eixos','4.300','largura','2.500 mm','altura','3.600 mm','peso_ordem_marcha','13.270 kg','observacao_fonte','CMT em divergência: a tabela informa 100 t e o destaque, 80 t. Confirmar com o fabricante.'),CONCAT(@st_root,'sitrak-c7h-ev-6x4-100-eletrico'),1),
('howo','105 Mining Truck','HOWO 105 Mining Truck','howo-105-mining-truck',
 'Weichai WP13G530E310','530 hp',NULL,'Allison 4870 WBD automática, 7 marchas + OMFB PTO','105.000 kg','105.000 kg',NULL,
 JSON_OBJECT('tipo_carroceria','Caminhão rígido com caçamba','configuracao','6x4','energia','Diesel','modelo_cabine','HKZT','mercado','Mineração fora de estrada','emissoes','Não aplicável, segundo a fonte','pbt_tecnico','105.000 kg (fora de estrada)','cmt','150.000 kg (fora de estrada)','cilindrada','13 L (nominal)','capacidade_cacamba','39 m³','tanque_combustivel','600 L','entre_eixos','3.950 + 1.750','comprimento','9.400 mm','largura','3.760 mm','altura','4.490 mm','peso_ordem_marcha','40.000 kg'),CONCAT(@st_root,'howo-105-mining-truck'),1),
('howo','TX','HOWO TX EV 8x4 C','howo-tx-ev-8x4-c',
 'TZ445XSF60-ZQ15','400 kW nominal / 600 kW de pico','1.800 Nm nominal / 3.200 Nm de pico','HW19709XA, 8 marchas + HW70 PTO','29.000 kg',NULL,'6,73:1',
 JSON_OBJECT('tipo_carroceria','Caminhão rígido','configuracao','8x4','energia','100% elétrico','modelo_cabine','TX-K','mercado','Construção e mineração','pbt_legal','29.000 kg','pbt_tecnico','31.000 kg','bateria','CATL 600 kWh; 618,24 V','cmt','100.000 kg (padrão); 110.000 kg (opcional)','entre_eixos','1.800 + 3.992 + 1.415','comprimento','9.400 mm','largura','2.500 mm','altura','3.600 mm','peso_ordem_marcha','17.300 kg','observacao_fonte','PBTC em divergência: a tabela informa 75 t e o destaque, 45 t. Confirmar com o fabricante.'),CONCAT(@st_root,'howo-tx-ev-8x4-c'),1);

UPDATE tmp_sinotruk_047 SET specs=JSON_MERGE_PATCH(specs,JSON_OBJECT('tipo_veiculo','Caminhão','grupo_fabricante','SINOTRUK','fonte_oficial',fonte,'conferido_em','2026-12-02'));
UPDATE tmp_sinotruk_047 SET specs=JSON_SET(specs,'$.ficha_formato','html') WHERE ficha_html=1;

START TRANSACTION;
INSERT INTO marcas (nome,slug,pais_origem,site_oficial,descricao,ativo)
VALUES ('SITRAK','sitrak','China','https://www.sinotruk.com.br/sitrak','Marca rodoviária do grupo SINOTRUK.',1),
       ('HOWO','howo','China','https://www.sinotruk.com.br/howo','Marca do grupo SINOTRUK para construção e mineração.',1)
ON DUPLICATE KEY UPDATE nome=marcas.nome;

INSERT INTO familias (marca_id,tipo_veiculo,nome,descricao,ativo)
SELECT ma.id,'caminhao',s.familia,CONCAT('Linha ',s.familia,' da ',ma.nome),1
FROM (SELECT DISTINCT marca_slug,familia FROM tmp_sinotruk_047) s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
WHERE NOT EXISTS (SELECT 1 FROM familias f WHERE f.marca_id=ma.id AND CONVERT(f.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.familia);

INSERT INTO modelos (familia_id,nome,slug,descricao,motor,potencia,torque,transmissao,pbt,pbtc,relacao_reducao,especificacoes,ativo)
SELECT f.id,s.nome,s.slug,CONCAT('Modelo do grupo SINOTRUK para ',JSON_UNQUOTE(JSON_EXTRACT(s.specs,'$.mercado')),'.'),
 s.motor,s.potencia,s.torque,s.transmissao,s.pbt,s.pbtc,s.reducao,s.specs,1
FROM tmp_sinotruk_047 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id AND CONVERT(f.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.familia
WHERE NOT EXISTS (SELECT 1 FROM modelos m WHERE CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug
 OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome);

-- Vincula a variante confirmada sem sobrescrever imagem, estado ou especificação existente.
UPDATE modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id
JOIN tmp_sinotruk_047 s ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
 AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
SET m.motor=COALESCE(NULLIF(TRIM(m.motor),''),s.motor),m.potencia=COALESCE(NULLIF(TRIM(m.potencia),''),s.potencia),
 m.torque=COALESCE(NULLIF(TRIM(m.torque),''),s.torque),m.transmissao=COALESCE(NULLIF(TRIM(m.transmissao),''),s.transmissao),
 m.pbt=COALESCE(NULLIF(TRIM(m.pbt),''),s.pbt),m.pbtc=COALESCE(NULLIF(TRIM(m.pbtc),''),s.pbtc),
 m.relacao_reducao=COALESCE(NULLIF(TRIM(m.relacao_reducao),''),s.reducao),
 m.especificacoes=JSON_MERGE_PATCH(s.specs,COALESCE(m.especificacoes,JSON_OBJECT()));

INSERT INTO modelo_documentos (modelo_id,tipo,titulo,arquivo,url_origem,fonte_pagina,ativo)
SELECT m.id,IF(s.ficha_html=1,'ficha_tecnica','outro'),
 CONCAT(IF(s.ficha_html=1,'Ficha técnica oficial (HTML) — ','Referência oficial — '),s.nome),NULL,s.fonte,s.fonte,1
FROM tmp_sinotruk_047 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id
JOIN modelos m ON m.familia_id=f.id AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
WHERE NOT EXISTS (SELECT 1 FROM modelo_documentos d WHERE d.modelo_id=m.id AND d.tipo=IF(s.ficha_html=1,'ficha_tecnica','outro'));

INSERT INTO modelo_especificacoes_tecnicas (modelo_id,chave,rotulo,valor,unidade,fonte_url,conferido_em)
SELECT m.id,k.chave,k.rotulo,
 CASE k.chave WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque
 WHEN 'transmissao' THEN s.transmissao WHEN 'pbt' THEN s.pbt WHEN 'pbtc' THEN s.pbtc WHEN 'relacao_reducao' THEN s.reducao
 ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs,CONCAT('$.',k.chave))) END,
 IF(k.chave='entre_eixos','mm',NULL),s.fonte,'2026-12-02'
FROM tmp_sinotruk_047 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id
JOIN modelos m ON m.familia_id=f.id AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
CROSS JOIN (
 SELECT 'motor' chave,'Motor' rotulo UNION ALL SELECT 'potencia','Potência' UNION ALL SELECT 'potencia_nominal','Potência nominal em kW'
 UNION ALL SELECT 'torque','Torque' UNION ALL SELECT 'transmissao','Transmissão' UNION ALL SELECT 'relacao_reducao','Relação de redução'
 UNION ALL SELECT 'pbt','PBT informado' UNION ALL SELECT 'pbt_legal','PBT legal' UNION ALL SELECT 'pbt_tecnico','PBT técnico' UNION ALL SELECT 'pbtc','PBTC'
 UNION ALL SELECT 'cmt','CMT' UNION ALL SELECT 'entre_eixos','Entre-eixos' UNION ALL SELECT 'tipo_veiculo','Tipo de veículo'
 UNION ALL SELECT 'grupo_fabricante','Grupo fabricante' UNION ALL SELECT 'configuracao','Configuração / tração' UNION ALL SELECT 'energia','Energia'
 UNION ALL SELECT 'tipo_carroceria','Tipo de carroceria' UNION ALL SELECT 'modelo_cabine','Modelo de cabine' UNION ALL SELECT 'emissoes','Norma de emissões'
 UNION ALL SELECT 'bateria','Bateria' UNION ALL SELECT 'carregamento','Carregamento' UNION ALL SELECT 'tanque_combustivel','Tanque de combustível' UNION ALL SELECT 'cilindrada','Cilindrada'
 UNION ALL SELECT 'comprimento','Comprimento' UNION ALL SELECT 'largura','Largura' UNION ALL SELECT 'altura','Altura' UNION ALL SELECT 'peso_ordem_marcha','Peso em ordem de marcha'
 UNION ALL SELECT 'capacidade_cacamba','Capacidade da caçamba' UNION ALL SELECT 'mercado','Mercado / aplicação' UNION ALL SELECT 'observacao_fonte','Observação da fonte'
) k
WHERE CASE k.chave WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque
 WHEN 'transmissao' THEN s.transmissao WHEN 'pbt' THEN s.pbt WHEN 'pbtc' THEN s.pbtc WHEN 'relacao_reducao' THEN s.reducao
 ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs,CONCAT('$.',k.chave))) END IS NOT NULL
ON DUPLICATE KEY UPDATE valor=modelo_especificacoes_tecnicas.valor;

INSERT INTO schema_migrations (versao,descricao) VALUES ('20261202_047','SINOTRUK Brasil: SITRAK e HOWO com fichas HTML oficiais e especificações por variante')
ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);
COMMIT;
DROP TEMPORARY TABLE tmp_sinotruk_047;

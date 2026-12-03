-- Drive Learn VW | Auditoria de 29/11/2026. Aplicar após as migrations de catálogo.
-- Só acrescenta variantes e completa lacunas. Não substitui imagens, anexos, preços ou curadoria.
-- Páginas de imprensa são referências (tipo 'outro'), não fichas técnicas.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

SET @volvo_fm_046='https://www.volvogroup.com/br/news-and-media/news/2026/nov/novo-volvo-fm-380-8x2-traz-mais-tecnologia--conforto-e-seguranca.html';
SET @volvo_vm_046='https://www.volvogroup.com/br/news-and-media/news/2026/nov/volvo-vm-b100-flex-amplia-a-oferta-de-modelos-da-marca-para-a-de.html';
SET @volvo_fh_046='https://www.volvogroup.com/br/news-and-media/news/2026/nov/volvo-lanca-no-brasil-a-serie-mundial-exclusiva-fh-100-anos--par.html';
SET @volvo_fh_vendas_046='https://www.volvogroup.com/br/news-and-media/news/2026/nov/volvo-fecha-r--3-5-bilhoes-em-negocios-na-fenatran-2026.html';
SET @iveco_bus_046='https://www.ivecogroup.com/media/brand_press_releases/2026/SOUTH-AMERICA-%28BR-PORTUG%29/Iveco-Bus/iveco_bus_inicia_vendas_da_linha_daily_minibus_hi-matic_apresentada_na_latbus_2026_20261105T200645T276_se2u42hhkmk1nsc43z4g3lsu';
SET @iveco_truck_046='https://www.ivecogroup.com/media/brand_press_releases/2026/SOUTH-AMERICA-%28BR-PORTUG%29/Iveco/iveco_transforma_experincia_em_valor_na_fenatran_2026_20261110T111936T317_nh0rtpvqq0hqyqmcczuprwgq';
SET @iveco_group_046='https://www.ivecogroup.com/media/corporate_press_releases/2026/november/iveco_group_at_fenatran_2026_showcasing_products_technology_and_services_in_latin_america';
SET @mb_046='https://www.mercedes-benz-trucks.com.br/imprensa/releases/mercedes-benz-na-fenatran-2026-lancamento-do-caminhao-eletrico-eactros-600-e-muitas-novidades-de-produtos-e-servicos-para-o-transporte-de-carga-759';

DROP TEMPORARY TABLE IF EXISTS tmp_catalogo_046;
CREATE TEMPORARY TABLE tmp_catalogo_046 (
  marca_slug VARCHAR(120) NOT NULL, familia VARCHAR(100) NOT NULL, segmento VARCHAR(10) NOT NULL,
  nome VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL PRIMARY KEY, descricao TEXT NOT NULL,
  motor VARCHAR(120), potencia VARCHAR(100), torque VARCHAR(100), transmissao VARCHAR(140), pbt VARCHAR(80),
  specs LONGTEXT NOT NULL, fonte VARCHAR(700) NOT NULL, ativo TINYINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_catalogo_046 VALUES
('volvo','FM','caminhao','Volvo FM 380 8x2','volvo-fm-380-8x2',
 'Caminhão rígido de quatro eixos, com dois eixos dianteiros direcionais e suspensão pneumática.',
 'Volvo 13 litros',NULL,NULL,'I-Shift automatizada, 7ª geração','36.500 kg',
 JSON_OBJECT('tipo_veiculo','Caminhão','configuracao','8x2','tipo_carroceria','Chassi rígido','mercado','Rodoviário, regional e urbano','freio_motor','VEB+ de 510 cv','situacao_comercial','Apresentado no Brasil em novembro de 2026'),@volvo_fm_046,1),
('volvo','VM','caminhao','Volvo VM 360 B100 Flex','volvo-vm-360-b100-flex',
 'Opção de motor para a linha VM de 360 cv; disponível em várias configurações de eixos, nas versões rígida e cavalo mecânico.',
 NULL,'360 cv',NULL,NULL,NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','energia','Diesel B15 a biodiesel puro B100','mercado','Rodoviário, urbano e fora de estrada','situacao_comercial','Disponível como opção na linha VM 360 no Brasil'),@volvo_vm_046,1),
('volvo','FH','caminhao','Volvo FH 100 Anos','volvo-fh-100-anos',
 'Edição limitada. As 100 unidades brasileiras foram vendidas na Fenatran 2026, com entregas previstas para o início de 2027.',
 NULL,NULL,NULL,NULL,NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','configuracao','6x2 ou 6x4, conforme versão','motorizacoes_divulgadas','500 cv ou 540 cv; o release não vincula cada potência a uma configuração de eixos','mercado','Brasil','situacao_comercial','Edição limitada; lote brasileiro vendido','fonte_vendas',@volvo_fh_vendas_046),@volvo_fh_046,1),
('iveco','Daily Minibus','onibus','IVECO Daily Minibus 45-180 Hi-Matic','iveco-daily-minibus-45-180-hi-matic',
 'Minibus com câmbio automático. A linha oferece configurações Fretamento, Turismo, Executivo e Vetrato.',
 'FPT F1C','180 cv','430 Nm','Hi-Matic automática de 8 marchas',NULL,
 JSON_OBJECT('tipo_veiculo','Minibus','mercado','Transporte de passageiros','situacao_comercial','Vendas iniciadas no Brasil em novembro de 2026'),@iveco_bus_046,1),
('iveco','Daily Minibus','onibus','IVECO Daily Minibus 50-180 Hi-Matic','iveco-daily-minibus-50-180-hi-matic',
 'Minibus com câmbio automático. A linha oferece configurações Fretamento, Turismo, Executivo e Vetrato.',
 'FPT F1C','180 cv','430 Nm','Hi-Matic automática de 8 marchas',NULL,
 JSON_OBJECT('tipo_veiculo','Minibus','mercado','Transporte de passageiros','situacao_comercial','Vendas iniciadas no Brasil em novembro de 2026'),@iveco_bus_046,1),
('iveco','Tector','caminhao','IVECO Tector 9-190 Auto-Shift','iveco-tector-9-190-auto-shift',
 'Configuração com transmissão automatizada, distinta do Tector com câmbio manual.',
 NULL,NULL,NULL,'Auto-Shift automatizada',NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','mercado','Brasil','situacao_comercial','Apresentado na Fenatran 2026; início de vendas não confirmado na fonte'),@iveco_truck_046,0),
('iveco','Tector','caminhao','IVECO Tector 11-190 Auto-Shift','iveco-tector-11-190-auto-shift',
 'Configuração com transmissão automatizada, distinta do Tector com câmbio manual.',
 NULL,NULL,NULL,'Auto-Shift automatizada',NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','mercado','Brasil','situacao_comercial','Apresentado na Fenatran 2026; início de vendas não confirmado na fonte'),@iveco_truck_046,0),
('iveco','S-Way','caminhao','IVECO S-Way Vulcano','iveco-s-way-vulcano',
 'Edição especial S-Way com série prevista de 50 unidades.',
 NULL,NULL,NULL,NULL,NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','mercado','Apresentado no Brasil','situacao_comercial','Apresentado na Fenatran 2026; início de vendas não confirmado na fonte'),@iveco_group_046,0),
('mercedes-benz','Novo Accelo','caminhao','Accelo 1117 Transporte de Valores','mercedes-accelo-1117-transporte-de-valores',
 'Variante fornecida sem cabine, preparada para instalação de carroceria blindada pelo implementador.',
 NULL,NULL,NULL,NULL,NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','tipo_carroceria','Chassi sem cabine','mercado','Transporte de valores e cargas de alto valor','situacao_comercial','Lançado na Fenatran 2026; encomenda inicial de 10 unidades confirmada'),@mb_046,1),
('mercedes-benz','Atego','caminhao','Atego 3433 6x4 Entre-eixos Curto','mercedes-atego-3433-6x4-3600',
 'Versão de entre-eixos curto para construção civil, preparada para caçamba basculante ou betoneira.',
 NULL,NULL,NULL,NULL,NULL,
 JSON_OBJECT('tipo_veiculo','Caminhão','configuracao','6x4','entre_eixos','3600','mercado','Construção civil','situacao_comercial','Nova configuração apresentada na Fenatran 2026'),@mb_046,1);

START TRANSACTION;
INSERT INTO familias (marca_id,tipo_veiculo,nome,descricao,ativo)
SELECT ma.id,s.segmento,s.familia,CONCAT('Linha ',s.familia,' da ',ma.nome),1
FROM (SELECT DISTINCT marca_slug,familia,segmento FROM tmp_catalogo_046) s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
WHERE NOT EXISTS (SELECT 1 FROM familias f WHERE f.marca_id=ma.id AND CONVERT(f.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.familia);

INSERT INTO modelos (familia_id,nome,slug,descricao,motor,potencia,torque,transmissao,pbt,especificacoes,ativo)
SELECT f.id,s.nome,s.slug,s.descricao,s.motor,s.potencia,s.torque,s.transmissao,s.pbt,
       JSON_MERGE_PATCH(s.specs,JSON_OBJECT('fonte_oficial',s.fonte,'conferido_em','2026-11-29')),s.ativo
FROM tmp_catalogo_046 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id AND CONVERT(f.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.familia
WHERE NOT EXISTS (SELECT 1 FROM modelos m
 WHERE CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug
    OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome);

UPDATE modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id
JOIN tmp_catalogo_046 s ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
 AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
SET m.motor=COALESCE(NULLIF(TRIM(m.motor),''),s.motor),m.potencia=COALESCE(NULLIF(TRIM(m.potencia),''),s.potencia),
    m.torque=COALESCE(NULLIF(TRIM(m.torque),''),s.torque),m.transmissao=COALESCE(NULLIF(TRIM(m.transmissao),''),s.transmissao),
    m.pbt=COALESCE(NULLIF(TRIM(m.pbt),''),s.pbt),
    m.especificacoes=JSON_MERGE_PATCH(JSON_MERGE_PATCH(s.specs,JSON_OBJECT('fonte_oficial',s.fonte,'conferido_em','2026-11-29')),COALESCE(m.especificacoes,JSON_OBJECT()));

INSERT INTO modelo_documentos (modelo_id,tipo,titulo,arquivo,url_origem,fonte_pagina,ativo)
SELECT m.id,'outro',CONCAT('Referência oficial — ',s.nome),NULL,s.fonte,s.fonte,1
FROM tmp_catalogo_046 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id
JOIN modelos m ON m.familia_id=f.id AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
WHERE NOT EXISTS (SELECT 1 FROM modelo_documentos d WHERE d.modelo_id=m.id AND d.tipo='outro');

INSERT INTO modelo_especificacoes_tecnicas (modelo_id,chave,rotulo,valor,unidade,fonte_url,conferido_em)
SELECT m.id,k.chave,k.rotulo,
 CASE k.chave WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque
  WHEN 'transmissao' THEN s.transmissao WHEN 'pbt' THEN s.pbt ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs,CONCAT('$.',k.chave))) END,
 IF(k.chave='entre_eixos','mm',NULL),s.fonte,'2026-11-29'
FROM tmp_catalogo_046 s
JOIN marcas ma ON CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
JOIN familias f ON f.marca_id=ma.id
JOIN modelos m ON m.familia_id=f.id AND (CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug OR CONVERT(TRIM(m.nome) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.nome)
CROSS JOIN (
 SELECT 'motor' chave,'Motor' rotulo UNION ALL SELECT 'potencia','Potência' UNION ALL SELECT 'torque','Torque'
 UNION ALL SELECT 'transmissao','Transmissão' UNION ALL SELECT 'pbt','PBT técnico' UNION ALL SELECT 'entre_eixos','Entre-eixos'
 UNION ALL SELECT 'tipo_veiculo','Tipo de veículo' UNION ALL SELECT 'configuracao','Configuração / tração'
 UNION ALL SELECT 'energia','Energia / propulsão' UNION ALL SELECT 'tipo_carroceria','Tipo de carroceria'
 UNION ALL SELECT 'freio_motor','Freio-motor' UNION ALL SELECT 'motorizacoes_divulgadas','Motorizações divulgadas'
 UNION ALL SELECT 'mercado','Mercado / aplicação' UNION ALL SELECT 'situacao_comercial','Situação comercial'
) k
WHERE CASE k.chave WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque
 WHEN 'transmissao' THEN s.transmissao WHEN 'pbt' THEN s.pbt ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs,CONCAT('$.',k.chave))) END IS NOT NULL
ON DUPLICATE KEY UPDATE valor=modelo_especificacoes_tecnicas.valor;

INSERT INTO schema_migrations (versao,descricao)
VALUES ('20261129_046','Auditoria oficial: variantes Volvo, Mercedes-Benz e IVECO na Fenatran e Daily Minibus Hi-Matic')
ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);
COMMIT;
DROP TEMPORARY TABLE tmp_catalogo_046;

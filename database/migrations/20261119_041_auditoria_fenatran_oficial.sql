-- Drive Learn VW | Auditoria oficial de 19/11/2026
-- Executar apos 20261027_038. Nao conecta ao banco automaticamente.
-- Mercedes-Benz: eActros 600 LS 4x2 (com vendas iniciadas no Brasil).
-- BYD: eT35 e eT75 (apresentados na Fenatran; comercializacao nao confirmada na fonte).
-- Nao inclui prototipos, nem interpreta exposicao como disponibilidade comercial.
-- Fotos oficiais nao foram copiadas: a fonte nao declara licenca para redistribuicao no catalogo.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DROP TABLE IF EXISTS migration_catalogo_20261119_041;
CREATE TABLE migration_catalogo_20261119_041 (
  marca_slug VARCHAR(140) NOT NULL,
  familia VARCHAR(120) NOT NULL,
  nome VARCHAR(180) NOT NULL,
  slug VARCHAR(180) NOT NULL PRIMARY KEY,
  descricao TEXT,
  motor VARCHAR(160), potencia VARCHAR(120), torque VARCHAR(120), transmissao VARCHAR(180),
  pbt VARCHAR(80), pbtc VARCHAR(100),
  specs_json LONGTEXT NOT NULL,
  fonte_url VARCHAR(700) NOT NULL,
  ficha_url VARCHAR(700) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migration_catalogo_20261119_041 VALUES
('mercedes-benz','eActros','eActros 600 LS 4x2','mercedes-eactros-600-ls-4x2',
 'Cavalo mecanico eletrico para transporte de media e longa distancia; vendas iniciadas no Brasil em novembro de 2026.',
 'Eixo eletrico com dois motores sincronos de ima permanente','400 kW (543 cv)','624 Nm','Automatizada de 4 marchas',
 '22.000 kg',NULL,
 '{"tipo_veiculo":"Caminhão","energia":"100% elétrico","configuracao":"4x2, cavalo mecânico","tipo_carroceria":"Cavalo mecânico","bateria":"LFP; 621 kWh instalados / 600 kWh utilizáveis","autonomia":"500 a 600 km, conforme operação","carregamento":"CCS2 DC até 400 kW; 10% a 80% em aproximadamente 70 min","cmt":"44.000 kg","entre_eixos":"4.000 mm","comprimento":"6.253 mm","situacao_comercial":"Vendas iniciadas no Brasil em novembro de 2026","mercado":"Brasil","consultado_em":"2026-11-19"}',
 'https://www.mercedes-benz-trucks.com.br/caminhoes/eactros',
 'https://salandingpagespaasprod.blob.core.windows.net/institutional-public/storage/assets/gallery/docs/eactros-600-ls-4x2.pdf'),
('byd','Caminhões Elétricos','BYD eT35','byd-et35',
 'Caminhao eletrico para entregas urbanas apresentado pela BYD na Fenatran 2026. Oferta comercial ainda nao confirmada pela fonte.',
 NULL,NULL,NULL,NULL,'3.500 kg',NULL,
 '{"tipo_veiculo":"Caminhão","energia":"100% elétrico","configuracao":"Distribuição urbana","tipo_carroceria":"Caminhão leve","bateria":"Blade LFP","autonomia":"Até 270 km","capacidade_carga":"Aproximadamente 1.700 kg","situacao_comercial":"Apresentado na Fenatran 2026; disponibilidade comercial não confirmada","mercado":"Brasil","consultado_em":"2026-11-19"}',
 'https://www.byd.com/br/da-ultima-milha-as-60-toneladas-BYD-estreia-na-Fenatran-com-bateria-Blade-nos-caminhoes-e-aposta-no-transporte-pesado',NULL),
('byd','Caminhões Elétricos','BYD eT75','byd-et75',
 'Caminhao eletrico para distribuicao urbana e regional apresentado pela BYD na Fenatran 2026. Oferta comercial ainda nao confirmada pela fonte.',
 NULL,NULL,NULL,NULL,'7.500 kg',NULL,
 '{"tipo_veiculo":"Caminhão","energia":"100% elétrico","configuracao":"Distribuição urbana e regional","tipo_carroceria":"Caminhão leve","bateria":"Blade LFP","autonomia":"Até 270 km","capacidade_carga":"Aproximadamente 4.500 kg","entre_eixos":"Duas opções; medidas não publicadas","situacao_comercial":"Apresentado na Fenatran 2026; disponibilidade comercial não confirmada","mercado":"Brasil","consultado_em":"2026-11-19"}',
 'https://www.byd.com/br/da-ultima-milha-as-60-toneladas-BYD-estreia-na-Fenatran-com-bateria-Blade-nos-caminhoes-e-aposta-no-transporte-pesado',NULL);

INSERT INTO familias (marca_id,tipo_veiculo,nome,descricao,ativo)
SELECT ma.id,'caminhao',s.familia,CONCAT('Linha ',s.familia,' da ',ma.nome),1
FROM (SELECT DISTINCT marca_slug,familia FROM migration_catalogo_20261119_041) s
JOIN marcas ma ON ma.slug COLLATE utf8mb4_unicode_ci=s.marca_slug COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM familias f WHERE f.marca_id=ma.id AND f.nome COLLATE utf8mb4_unicode_ci=s.familia COLLATE utf8mb4_unicode_ci);

INSERT INTO modelos (familia_id,nome,slug,descricao,motor,potencia,torque,transmissao,pbt,pbtc,especificacoes,ativo)
SELECT f.id,s.nome,s.slug,s.descricao,s.motor,s.potencia,s.torque,s.transmissao,s.pbt,s.pbtc,s.specs_json,1
FROM migration_catalogo_20261119_041 s
JOIN marcas ma ON ma.slug COLLATE utf8mb4_unicode_ci=s.marca_slug COLLATE utf8mb4_unicode_ci
JOIN familias f ON f.marca_id=ma.id AND f.nome COLLATE utf8mb4_unicode_ci=s.familia COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM modelos m WHERE m.slug COLLATE utf8mb4_unicode_ci=s.slug COLLATE utf8mb4_unicode_ci);

-- Reexecucao so completa lacunas; nao apaga curadoria manual.
UPDATE modelos m JOIN migration_catalogo_20261119_041 s ON m.slug COLLATE utf8mb4_unicode_ci=s.slug COLLATE utf8mb4_unicode_ci
SET m.motor=COALESCE(NULLIF(m.motor,''),s.motor),m.potencia=COALESCE(NULLIF(m.potencia,''),s.potencia),
    m.torque=COALESCE(NULLIF(m.torque,''),s.torque),m.transmissao=COALESCE(NULLIF(m.transmissao,''),s.transmissao),
    m.pbt=COALESCE(NULLIF(m.pbt,''),s.pbt),m.pbtc=COALESCE(NULLIF(m.pbtc,''),s.pbtc),
    m.especificacoes=JSON_MERGE_PATCH(s.specs_json,COALESCE(m.especificacoes,JSON_OBJECT()));

INSERT INTO modelo_documentos (modelo_id,tipo,titulo,arquivo,url_origem,fonte_pagina,ativo)
SELECT m.id,IF(s.ficha_url IS NULL,'outro','ficha_tecnica'),
       IF(s.ficha_url IS NULL,CONCAT('Fonte oficial - ',s.nome),CONCAT('Ficha tecnica oficial - ',s.nome)),
       IF(s.ficha_url IS NULL,NULL,'public/assets/documents/modelos/mercedes-eactros-600-ls-4x2-ficha-tecnica.pdf'),
       COALESCE(s.ficha_url,s.fonte_url),s.fonte_url,1
FROM migration_catalogo_20261119_041 s JOIN modelos m ON m.slug COLLATE utf8mb4_unicode_ci=s.slug COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM modelo_documentos d WHERE d.modelo_id=m.id AND d.url_origem COLLATE utf8mb4_unicode_ci=COALESCE(s.ficha_url,s.fonte_url) COLLATE utf8mb4_unicode_ci);

INSERT INTO modelo_especificacoes_tecnicas (modelo_id,chave,rotulo,valor,unidade,fonte_url,conferido_em)
SELECT m.id,k.chave,k.rotulo,
       CASE k.chave WHEN 'pbt' THEN s.pbt WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque WHEN 'transmissao' THEN s.transmissao
         ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs_json,CONCAT('$.',k.chave))) END,
       NULL,COALESCE(s.ficha_url,s.fonte_url),'2026-11-19'
FROM migration_catalogo_20261119_041 s JOIN modelos m ON m.slug COLLATE utf8mb4_unicode_ci=s.slug COLLATE utf8mb4_unicode_ci
CROSS JOIN (
 SELECT 'pbt' chave,'PBT' rotulo UNION ALL SELECT 'motor','Motor' UNION ALL SELECT 'potencia','Potência'
 UNION ALL SELECT 'torque','Torque' UNION ALL SELECT 'transmissao','Transmissão'
 UNION ALL SELECT 'energia','Energia / propulsão' UNION ALL SELECT 'configuracao','Configuração / tração'
 UNION ALL SELECT 'bateria','Bateria' UNION ALL SELECT 'autonomia','Autonomia'
 UNION ALL SELECT 'carregamento','Carregamento' UNION ALL SELECT 'cmt','CMT'
 UNION ALL SELECT 'capacidade_carga','Capacidade de carga' UNION ALL SELECT 'entre_eixos','Entre-eixos'
 UNION ALL SELECT 'comprimento','Comprimento' UNION ALL SELECT 'situacao_comercial','Situação comercial'
) k
WHERE CASE k.chave WHEN 'pbt' THEN s.pbt WHEN 'motor' THEN s.motor WHEN 'potencia' THEN s.potencia WHEN 'torque' THEN s.torque WHEN 'transmissao' THEN s.transmissao
      ELSE JSON_UNQUOTE(JSON_EXTRACT(s.specs_json,CONCAT('$.',k.chave))) END IS NOT NULL
ON DUPLICATE KEY UPDATE valor=VALUES(valor),fonte_url=VALUES(fonte_url),conferido_em=VALUES(conferido_em);

INSERT INTO schema_migrations (versao,descricao) VALUES ('20261119_041','Auditoria oficial Fenatran 2026: eActros 600 LS 4x2, BYD eT35 e eT75')
ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

DROP TABLE migration_catalogo_20261119_041;

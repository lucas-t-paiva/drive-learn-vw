-- Após a 047: adota o primeiro valor listado na observação (tabela técnica).
-- Mantém a ressalva da fonte e não substitui valores já preenchidos.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DROP TEMPORARY TABLE IF EXISTS tmp_sinotruk_048;
CREATE TEMPORARY TABLE tmp_sinotruk_048 (
    slug VARCHAR(140) PRIMARY KEY,
    marca_slug VARCHAR(120) NOT NULL,
    chave VARCHAR(80) NOT NULL,
    valor VARCHAR(255) NOT NULL,
    fonte_url VARCHAR(700) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_sinotruk_048 (slug,marca_slug,chave,valor,fonte_url) VALUES
('sitrak-c7h-530-6x2-gnv','sitrak','pbtc','59.500 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-530-6x2-gnv'),
('sitrak-c7h-530-6x2-gnl','sitrak','pbtc','59.500 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-530-6x2-gnv'),
('sitrak-c7h-560-6x4-gnv','sitrak','pbtc','75.000 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-530-6x2-gnv'),
('sitrak-c7h-560-6x4-gnl','sitrak','pbtc','75.000 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-530-6x2-gnv'),
('howo-tx-ev-8x4-c','howo','pbtc','75.000 kg','https://www.sinotruk.com.br/modelo/howo-tx-ev-8x4-c'),
('sitrak-c7h-540-6x4','sitrak','cmt','100.000 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-540-6x4'),
('sitrak-c7h-580-6x4-performance','sitrak','cmt','100.000 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-540-6x4'),
('sitrak-c7h-ev-6x4-t','sitrak','cmt','100.000 kg','https://www.sinotruk.com.br/modelo/sitrak-c7h-ev-6x4-100-eletrico');

START TRANSACTION;
SET @sinotruk_048_ready=EXISTS(SELECT 1 FROM schema_migrations WHERE versao='20261202_047');

UPDATE modelos m
JOIN familias f ON f.id=m.familia_id AND f.tipo_veiculo='caminhao'
JOIN marcas ma ON ma.id=f.marca_id
JOIN tmp_sinotruk_048 s ON CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug
    AND CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
LEFT JOIN modelo_especificacoes_tecnicas t ON t.modelo_id=m.id
    AND CONVERT(t.chave USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.chave
SET m.pbtc=IF(s.chave='pbtc',s.valor,m.pbtc),
    m.especificacoes=IF(s.chave='cmt',JSON_SET(COALESCE(m.especificacoes,JSON_OBJECT()),'$.cmt',s.valor),m.especificacoes)
WHERE @sinotruk_048_ready=1
  AND (t.modelo_id IS NULL OR CONVERT(TRIM(t.valor) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.valor)
  AND ((s.chave='pbtc' AND NULLIF(TRIM(m.pbtc),'') IS NULL)
    OR (s.chave='cmt' AND NULLIF(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(m.especificacoes,'$.cmt'))),''),'null') IS NULL));

INSERT INTO modelo_especificacoes_tecnicas (modelo_id,chave,rotulo,valor,unidade,fonte_url,conferido_em)
SELECT m.id,s.chave,UPPER(s.chave),s.valor,NULL,s.fonte_url,'2026-12-02'
FROM tmp_sinotruk_048 s
JOIN modelos m ON CONVERT(m.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.slug
JOIN familias f ON f.id=m.familia_id AND f.tipo_veiculo='caminhao'
JOIN marcas ma ON ma.id=f.marca_id
    AND CONVERT(ma.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.marca_slug
WHERE @sinotruk_048_ready=1
  AND CONVERT(TRIM(IF(s.chave='pbtc',m.pbtc,JSON_UNQUOTE(JSON_EXTRACT(m.especificacoes,'$.cmt')))) USING utf8mb4) COLLATE utf8mb4_unicode_ci=s.valor
ON DUPLICATE KEY UPDATE valor=modelo_especificacoes_tecnicas.valor;

INSERT INTO schema_migrations (versao,descricao)
SELECT '20261202_048','SINOTRUK: usa a tabela técnica como referência para PBTC e CMT'
WHERE @sinotruk_048_ready=1
ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

COMMIT;
DROP TEMPORARY TABLE tmp_sinotruk_048;

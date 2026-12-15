-- Referências FIPE revisadas manualmente. Não importa preços fictícios.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS modelo_fipe_consultas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 modelo_id BIGINT UNSIGNED NOT NULL,
 codigo_fipe VARCHAR(8) NULL,
 descricao_fipe VARCHAR(255) NULL,
 combustivel VARCHAR(60) NULL,
 ano_modelo SMALLINT UNSIGNED NOT NULL,
 referencia_mes DATE NOT NULL,
 valor_usado DECIMAL(14,2) NULL,
 valor_zero_km DECIMAL(14,2) NULL,
 status ENUM('pendente','consultado','sem_correspondencia') NOT NULL,
 fonte_url VARCHAR(700) NOT NULL,
 consultado_em DATE NOT NULL,
 observacao VARCHAR(2000) NULL,
 origem ENUM('manual','csv') NOT NULL,
 revisado_por BIGINT UNSIGNED NOT NULL,
 fingerprint CHAR(64) NOT NULL UNIQUE,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_fipe_modelo_ref(modelo_id,status,referencia_mes,id),
 FOREIGN KEY(modelo_id) REFERENCES modelos(id),
 FOREIGN KEY(revisado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO schema_migrations(versao,descricao) VALUES('20261214_050','Referencias FIPE por ano-modelo e mes, revisao manual e importacao CSV; sem API') ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

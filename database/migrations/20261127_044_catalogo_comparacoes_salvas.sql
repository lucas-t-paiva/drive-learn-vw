SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS catalogo_comparacoes_salvas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 usuario_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(120) NOT NULL,
 modelos_json TEXT NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uk_catalogo_comparacao_usuario_nome(usuario_id,nome),
 FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO schema_migrations(versao,descricao) VALUES('20261127_044','Comparacoes pessoais salvas do catalogo tecnico') ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

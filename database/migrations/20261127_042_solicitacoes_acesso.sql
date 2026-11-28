-- Importar na HostGator antes de publicar o codigo. Reexecucao segura.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS access_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(140) NOT NULL, chapa VARCHAR(80) NOT NULL,
 email VARCHAR(180) NOT NULL, setor_informado VARCHAR(140) NOT NULL,
 local_informado VARCHAR(180) NOT NULL, empresa_informada VARCHAR(180) NOT NULL,
 status ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'pendente',
 email_pendente VARCHAR(180) GENERATED ALWAYS AS (CASE WHEN status='pendente' THEN email ELSE NULL END) STORED,
 UNIQUE KEY uk_access_requests_pending(email_pendente),
 origem ENUM('publico','lote') NOT NULL DEFAULT 'publico',
 revisado_por BIGINT UNSIGNED NULL, usuario_id BIGINT UNSIGNED NULL,
 observacao VARCHAR(500) NULL, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 revisado_em DATETIME NULL,
 INDEX idx_access_requests_status(status,criado_em), INDEX idx_access_requests_email(email),
 FOREIGN KEY(revisado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
 FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO schema_migrations(versao,descricao) VALUES ('20261127_042','Solicitacoes de acesso e aprovacao em lote')
ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

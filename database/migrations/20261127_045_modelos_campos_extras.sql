SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS modelo_campos_extras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 chave VARCHAR(80) NOT NULL UNIQUE, rotulo VARCHAR(120) NOT NULL,
 tipo ENUM('texto','numero') NOT NULL DEFAULT 'texto', unidade VARCHAR(30) NULL,
 ajuda VARCHAR(255) NULL, ativo BOOLEAN NOT NULL DEFAULT TRUE, ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO modelo_campos_extras(chave,rotulo,unidade,ajuda) VALUES
('extra__cmt','CMT','kg','Capacidade máxima de tração. Não confundir com PBTC.'),
('extra__largura','Largura','mm','Indique se inclui retrovisores ou se é a largura da carroceria.'),
('extra__altura','Altura','mm','Informe a configuração de cabine/carroceria considerada.'),
('extra__tanque','Tanque de combustível','L','Registre opções e condições quando houver mais de um tanque.'),
('extra__carga','Capacidade de carga','kg','Informe a versão e o critério legal/técnico.'),
('extra__freios','Freios',NULL,'Descrição do sistema conforme a ficha.'),
('extra__suspensao','Suspensão',NULL,'Diferencie dianteira e traseira.'),
('extra__pneus','Pneus',NULL,'Medida e condições divulgadas pelo fabricante.');
INSERT INTO schema_migrations(versao,descricao) VALUES('20261127_045','Definicoes de campos extras dos modelos; valores preservados no JSON de especificacoes') ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

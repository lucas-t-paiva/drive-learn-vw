-- Importar antes de publicar o codigo. Nao exclui cadastros existentes.
SET NAMES utf8mb4;
DROP PROCEDURE IF EXISTS dl_user_identifiers_043;
DELIMITER $$
CREATE PROCEDURE dl_user_identifiers_043()
BEGIN
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='telefone') THEN
  ALTER TABLE usuarios ADD telefone VARCHAR(20) NULL;
 END IF;
 IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='chapa') THEN
  ALTER TABLE usuarios ADD chapa VARCHAR(80) NULL;
 END IF;
 UPDATE usuarios SET telefone=NULL WHERE telefone='';
 UPDATE usuarios SET chapa=NULL WHERE chapa='';
 IF EXISTS(SELECT telefone FROM usuarios WHERE telefone IS NOT NULL GROUP BY telefone HAVING COUNT(*)>1) OR EXISTS(SELECT chapa FROM usuarios WHERE chapa IS NOT NULL GROUP BY chapa HAVING COUNT(*)>1) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Telefones ou chapas duplicados: revise os dados antes de criar os indices.';
 END IF;
 IF NOT EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND INDEX_NAME='uk_usuarios_telefone') THEN
  ALTER TABLE usuarios ADD UNIQUE KEY uk_usuarios_telefone(telefone);
 END IF;
 IF NOT EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND INDEX_NAME='uk_usuarios_chapa') THEN
  ALTER TABLE usuarios ADD UNIQUE KEY uk_usuarios_chapa(chapa);
 END IF;
 -- Nome normalizado impede duplicidade mesmo com slugs diferentes. Nao renomeia modelos automaticamente.
 IF EXISTS(SELECT LOWER(TRIM(nome)) FROM modelos GROUP BY LOWER(TRIM(nome)) HAVING COUNT(*)>1) THEN
  SELECT 'ATENCAO: modelos duplicados preexistentes; indice de nome nao foi criado. Corrija e reexecute.' aviso;
  SELECT LOWER(TRIM(nome)) nome,COUNT(*) quantidade FROM modelos GROUP BY LOWER(TRIM(nome)) HAVING COUNT(*)>1;
 ELSE
  IF NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='modelos' AND COLUMN_NAME='nome_unico') THEN
   ALTER TABLE modelos ADD nome_unico VARCHAR(180) GENERATED ALWAYS AS (LOWER(TRIM(nome))) STORED;
  END IF;
  IF NOT EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='modelos' AND INDEX_NAME='uk_modelos_nome_unico') THEN
   ALTER TABLE modelos ADD UNIQUE KEY uk_modelos_nome_unico(nome_unico);
  END IF;
 END IF;
END$$
DELIMITER ;
CALL dl_user_identifiers_043();
DROP PROCEDURE dl_user_identifiers_043;
INSERT INTO schema_migrations(versao,descricao) VALUES('20261127_043','Telefone, chapa e unicidade de modelos') ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);

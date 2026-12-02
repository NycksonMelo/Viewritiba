-- E-mail e nome de categoria sem diferenciar maiúsculas, como no MySQL.
CREATE EXTENSION IF NOT EXISTS citext;
ALTER TABLE participante ALTER COLUMN email TYPE citext;
ALTER TABLE organizador ALTER COLUMN email TYPE citext;
ALTER TABLE categoria ALTER COLUMN nome_categoria TYPE citext;
-- Datas sem microssegundos, no mesmo formato do MySQL.
ALTER TABLE comentario ALTER COLUMN data TYPE TIMESTAMP(0);
ALTER TABLE avaliacao_comentario ALTER COLUMN data_criacao TYPE TIMESTAMP(0);
ALTER TABLE compartilhamento ALTER COLUMN data_compartilhamento TYPE TIMESTAMP(0);
ALTER TABLE conta_banimento ALTER COLUMN banido_em TYPE TIMESTAMP(0);

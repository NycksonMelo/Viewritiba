-- Marca quando um comentário foi editado.
ALTER TABLE avaliacao_comentario ADD COLUMN IF NOT EXISTS editado_em TIMESTAMP(0);

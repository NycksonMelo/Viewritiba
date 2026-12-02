#!/usr/bin/env bash
# Envia schema e dados do PostgreSQL local para o Supabase, em uma única transação:
# se algo falhar, nada é gravado. A senha é digitada na hora e não é salva.
set -euo pipefail
cd "$(dirname "$0")"

read -rp "URL do Session pooler, SEM a senha (postgresql://postgres.xxxx@...:5432/postgres): " URL
if [[ "$URL" != *.pooler.supabase.com:5432/* ]]; then
  echo "Essa não é a URL do Session pooler. O servidor deve terminar em .pooler.supabase.com:5432 (e não começar com db.)." >&2
  exit 1
fi
read -rsp "Senha do banco: " PGPASSWORD; echo
export PGPASSWORD

local_db() { docker compose exec -T db "$@"; }
TABELAS="avaliacao_comentario categoria comentario compartilhamento conta_banimento evento evento_categoria favorito organizador participante"

{
  cat schema.sql
  # RLS sem políticas: a chave publicável não lê nem grava nada
  for t in $TABELAS; do echo "ALTER TABLE public.$t ENABLE ROW LEVEL SECURITY;"; done
  echo "DELETE FROM public.categoria;"
  local_db pg_dump -U viewritiba --data-only --no-owner --schema=public viewritiba
} | docker compose exec -T -e PGPASSWORD db psql "$URL" -q -v ON_ERROR_STOP=1 --single-transaction >/dev/null

echo "Enviado. Registros no Supabase:"
for t in $TABELAS; do
  docker compose exec -T -e PGPASSWORD db psql "$URL" -Atc "SELECT '$t', count(*) FROM public.$t"
done

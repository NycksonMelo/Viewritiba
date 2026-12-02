#!/usr/bin/env python3
"""Copia os dados do MySQL (porta 3310) para o PostgreSQL local.
ATENÇÃO: apaga o conteúdo atual do PostgreSQL. O MySQL é apenas lido."""
import pathlib, subprocess

MYSQL = ["mysql", "-h127.0.0.1", "-P3310", "-uroot", "--default-character-set=utf8mb4",
         "-N", "-B", "--raw", "viewritiba"]
PG = ["docker", "compose", "-f", str(pathlib.Path(__file__).with_name("docker-compose.yml")),
      "exec", "-T", "db", "psql", "-U", "viewritiba", "-d", "viewritiba",
      "-q", "-At", "-v", "ON_ERROR_STOP=1"]

def run(cmd, entrada):
    return subprocess.run(cmd, input=entrada, check=True, capture_output=True, encoding="utf-8").stdout

tabelas = run(MYSQL, "SHOW TABLES").split()
sql = ["BEGIN;", f"TRUNCATE {', '.join(tabelas)} RESTART IDENTITY;"]
totais = {}
for t in tabelas:
    cols = run(MYSQL, "SELECT column_name, extra FROM information_schema.columns "
               f"WHERE table_schema=DATABASE() AND table_name='{t}' ORDER BY ordinal_position")
    cols = [l.split("\t") for l in cols.splitlines()]
    campos = ", ".join(f"'{c[0]}', `{c[0]}`" for c in cols)
    # JSON_OBJECT gera uma linha por registro, com quebras de linha escapadas
    linhas = run(MYSQL, f"SELECT JSON_OBJECT({campos}) FROM `{t}`").split("\n")[:-1]
    totais[t] = len(linhas)
    for linha in linhas:
        valor = linha.replace("'", "''")
        sql.append(f"INSERT INTO {t} OVERRIDING SYSTEM VALUE "
                   f"SELECT * FROM json_populate_record(NULL::{t}, '{valor}');")
    for nome, extra in cols:
        if "auto_increment" in extra:
            sql.append(f"SELECT setval(pg_get_serial_sequence('{t}','{nome}'), "
                       f"COALESCE(MAX({nome}),0)+1, false) FROM {t};")
sql.append("COMMIT;")
run(PG, "\n".join(sql))

for t, n in totais.items():
    pg = int(run(PG, f"SELECT count(*) FROM {t};"))
    print(f"{t:22} mysql={n:<5} postgres={pg:<5} {'ok' if n == pg else 'DIFERENTE'}")

<?php
// Conexão única com o PostgreSQL (Supabase), via PDO.
// A classe Banco oferece os mesmos métodos do mysqli que o projeto já usa.
// Os dados de acesso ficam em config/banco.local.php, que NÃO vai para o Git.

// Converte o erro do PostgreSQL para mysqli_sql_exception, com os códigos
// que o projeto já trata (1062 = duplicado, 1451 = registro em uso).
function erro_banco(PDOException $e): mysqli_sql_exception
{
    $codigos = ['23505' => 1062, '23503' => 1451];
    return new mysqli_sql_exception($e->getMessage(), $codigos[(string) $e->getCode()] ?? 1, $e);
}

class Resultado
{
    public int $num_rows;
    private array $linhas;
    private int $posicao = 0;

    public function __construct(array $linhas)
    {
        $this->linhas = $linhas;
        $this->num_rows = count($linhas);
    }

    public function fetch_assoc(): ?array
    {
        return $this->linhas[$this->posicao++] ?? null;
    }

    public function fetch_all($modo = null): array
    {
        return $this->linhas;
    }
}

// Booleanos viram 0/1, como no MySQL. Em query() o mysqli devolve números como texto.
function linhas_banco(PDOStatement $stmt, bool $como_texto): array
{
    $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($linhas as &$linha) {
        foreach ($linha as &$valor) {
            if (is_bool($valor)) {
                $valor = (int) $valor;
            }
            if ($como_texto && $valor !== null) {
                $valor = (string) $valor;
            }
        }
        unset($valor);
    }
    return $linhas;
}

class Comando
{
    public int $affected_rows = 0;
    public $insert_id = 0;
    public string $error = '';
    private array $parametros = [];

    public function __construct(private PDOStatement $stmt, private PDO $pdo)
    {
    }

    public function bind_param(string $tipos, &...$valores): bool
    {
        $this->parametros = [];
        foreach ($valores as $i => &$valor) {
            $this->parametros[$i] = &$valor;
        }
        return true;
    }

    public function execute(): bool
    {
        try {
            $valores = array_map(
                fn($v) => is_bool($v) ? (int) $v : $v,
                array_values($this->parametros)
            );
            $this->stmt->execute($valores);
            $this->affected_rows = $this->stmt->rowCount();
            if (stripos(ltrim($this->stmt->queryString), 'INSERT') === 0) {
                try {
                    $this->insert_id = $this->pdo->inTransaction() ? $this->ultimoIdSeguro()
                        : (int) $this->pdo->lastInsertId();
                } catch (PDOException $e) {
                    $this->insert_id = 0; // tabela sem ID automático
                }
            }
            return true;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            throw erro_banco($e);
        }
    }

    // Dentro de uma transação, um erro no lastval() abortaria tudo.
    private function ultimoIdSeguro(): int
    {
        $this->pdo->exec('SAVEPOINT ultimo_id');
        try {
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->exec('RELEASE SAVEPOINT ultimo_id');
            return $id;
        } catch (PDOException $e) {
            $this->pdo->exec('ROLLBACK TO SAVEPOINT ultimo_id');
            return 0;
        }
    }

    public function get_result(): Resultado
    {
        return new Resultado(linhas_banco($this->stmt, false));
    }

    public function close(): bool
    {
        $this->stmt->closeCursor();
        return true;
    }
}

class Banco
{
    public ?string $connect_error = null;
    public string $error = '';
    public $insert_id = 0;
    private PDO $pdo;

    public function __construct(array $c)
    {
        $dsn = "pgsql:host={$c['servidor']};port={$c['porta']};dbname={$c['banco']};sslmode={$c['ssl']}";
        $this->pdo = new PDO($dsn, $c['usuario'], $c['senha'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        // Mesmo horário que o site usa nas datas dos eventos
        $this->pdo->exec("SET TIME ZONE 'America/Sao_Paulo'");
    }

    public function prepare(string $sql): Comando
    {
        try {
            $comando = new Comando($this->pdo->prepare($sql), $this->pdo);
            return $comando;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            throw erro_banco($e);
        }
    }

    public function query(string $sql): Resultado
    {
        try {
            return new Resultado(linhas_banco($this->pdo->query($sql), true));
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            throw erro_banco($e);
        }
    }

    public function begin_transaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollback(): bool { return $this->pdo->rollBack(); }
    public function set_charset(string $c): bool { return true; }
    public function close(): bool { return true; }
}

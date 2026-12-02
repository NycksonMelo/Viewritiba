<?php
require_once __DIR__ . '/banco.php';

try {
    if (!is_file(__DIR__ . '/banco.local.php')) {
        throw new RuntimeException('Falta o arquivo config/banco.local.php (copie de banco.exemplo.php).');
    }
    $conexao = new Banco(require __DIR__ . '/banco.local.php');
} catch (PDOException | RuntimeException $erro) {
    error_log('Erro de conexão com o banco: ' . $erro->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode([
        'status' => 'erro',
        'mensagem' => 'Não foi possível conectar ao banco de dados.'
    ]));
}

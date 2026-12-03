<?php
// Regra: evento que já aconteceu não pode ser alterado nem excluído pelo organizador.
function bloquear_evento_realizado($conexao, $id, $id_organizador)
{
    $stmt = $conexao->prepare(
        'SELECT data_hora <= NOW() AS encerrado FROM evento WHERE id = ? AND id_organizador = ?'
    );
    $stmt->bind_param('ii', $id, $id_organizador);
    $stmt->execute();
    $evento = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($evento && (int) $evento['encerrado'] === 1) {
        http_response_code(403);
        echo json_encode([
            'status' => 'nok',
            'mensagem' => 'Este evento já aconteceu e não pode ser alterado nem excluído.',
            'data' => []
        ]);
        exit;
    }
}

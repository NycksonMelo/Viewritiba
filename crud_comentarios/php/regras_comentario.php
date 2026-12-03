<?php
// Regras de comentário:
// - só participante comenta; organizador apenas visualiza;
// - o evento precisa ter acontecido e estar nos favoritos do participante;
// - um comentário (com nota) por participante em cada evento;
// - o autor pode editar (fica marcado como "editado") e excluir o próprio comentário.

// Para um participante logado: devolve null se pode comentar, ou o motivo pelo qual não pode.
function motivo_nao_pode_comentar($conexao, $usuario, $id_evento)
{
    $stmt = $conexao->prepare('SELECT data_hora <= NOW() AS encerrado FROM evento WHERE id = ?');
    $stmt->bind_param('i', $id_evento);
    $stmt->execute();
    $evento = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$evento) {
        return 'Evento não encontrado.';
    }
    if ((int) $evento['encerrado'] !== 1) {
        return 'Só é possível comentar depois que o evento acontecer.';
    }

    $stmt = $conexao->prepare(
        "SELECT
            (SELECT COUNT(*) FROM favorito
              WHERE tipo_conta = 'participante' AND id_usuario = ? AND id_evento = ?) AS favoritos,
            (SELECT COUNT(*) FROM avaliacao_comentario
              WHERE tipo_conta = 'participante' AND id_usuario = ? AND id_evento = ?) AS comentarios"
    );
    $stmt->bind_param('iiii', $usuario['id'], $id_evento, $usuario['id'], $id_evento);
    $stmt->execute();
    $totais = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ((int) $totais['comentarios'] > 0) {
        return 'Você já comentou neste evento.';
    }
    if ((int) $totais['favoritos'] === 0) {
        return "Você não pode comentar neste evento.\nPara comentar num evento favorite ele antes.";
    }
    return null;
}

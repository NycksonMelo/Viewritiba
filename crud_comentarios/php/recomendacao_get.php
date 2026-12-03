<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION['participante_id'])) {
    http_response_code(401);
    echo json_encode([
        'status' => 'nok',
        'mensagem' => 'Faça login como participante para consultar os eventos.',
        'data' => []
    ]);
    exit;
}

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/../../crud_admin/php/banimentos.php';
require_once __DIR__ . '/recomendacao_algoritmo.php';
$id_participante = (int) $_SESSION['participante_id'];
exigir_conta_nao_banida($conexao, 'participante', $id_participante);
$retorno = [
    'status' => '',
    'mensagem' => '',
    'data' => []
];

$stmt = $conexao->prepare(
    "SELECT evento_categoria.id_categoria, COUNT(*) AS vezes FROM favorito
     INNER JOIN evento_categoria ON evento_categoria.id_evento = favorito.id_evento
     WHERE favorito.tipo_conta = 'participante' AND favorito.id_usuario = ?
     GROUP BY evento_categoria.id_categoria"
);
$stmt->bind_param("i", $id_participante);
$stmt->execute();
$favoritas = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'vezes', 'id_categoria');
$stmt->close();
// Só uma nota por participante em cada evento: vale a mais recente
$notas = "WITH notas AS (
    SELECT DISTINCT ON (tipo_conta, id_usuario, id_evento) id_evento, nota
      FROM avaliacao_comentario
     ORDER BY tipo_conta, id_usuario, id_evento, id_comentario DESC
)";

$media_geral = $conexao->query("$notas SELECT AVG(nota) AS media FROM notas")->fetch_assoc()['media'];
$media_geral = $media_geral === null ? null : (float) $media_geral;

$stmt = $conexao->prepare(
    "$notas
     SELECT evento.*, organizador.nome AS organizador,
            (SELECT string_agg(id_categoria::text, ',') FROM evento_categoria
              WHERE id_evento = evento.id) AS categorias,
            (SELECT AVG(nota) FROM notas WHERE id_evento = evento.id) AS nota_media,
            (SELECT COUNT(*) FROM notas
               INNER JOIN evento e ON e.id = notas.id_evento
              WHERE e.id_organizador = evento.id_organizador) AS notas_organizador,
            (SELECT AVG(notas.nota) FROM notas
               INNER JOIN evento e ON e.id = notas.id_evento
              WHERE e.id_organizador = evento.id_organizador) AS media_organizador,
            (SELECT COUNT(*) FROM favorito
              WHERE id_evento = evento.id AND tipo_conta = 'participante'
                AND id_usuario <> ?) AS favoritos_outros,
            (SELECT COUNT(*) FROM favorito
              WHERE id_evento = evento.id AND tipo_conta = 'participante'
                AND id_usuario = ?) AS favoritado
     FROM evento
     LEFT JOIN organizador ON organizador.id = evento.id_organizador
     ORDER BY evento.data_hora"
);
$stmt->bind_param("ii", $id_participante, $id_participante);
$stmt->execute();
$eventos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conexao->close();

$tabela = recomendar_eventos($eventos, $favoritas, $media_geral, new DateTime());

if (count($tabela) > 0) {
    $retorno = [
        'status' => 'ok',
        'mensagem' => 'Sucesso, consulta efetuada.',
        'data' => $tabela
    ];
} else {
    $retorno = [
        'status' => 'nok',
        'mensagem' => 'Não há registros',
        'data' => []
    ];
}
echo json_encode($retorno);

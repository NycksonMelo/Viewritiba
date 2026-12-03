<?php
session_start();
include_once('conexao.php');
include_once('../../php/usuario_logado.php');
require_once __DIR__ . '/regras_comentario.php';
header("Content-type:application/json;charset:utf-8");

$id_evento = (int)($_GET['id_evento'] ?? '');
if(!$id_evento){
    echo json_encode([
        'status' => 'nok',
        'mensagem_retorno' => 'ID do evento inválido.',
        'data' => []
    ]);
    exit;
}

$stmt = $conexao->prepare(
    "SELECT avaliacao_comentario.id_comentario AS id, avaliacao_comentario.texto, avaliacao_comentario.nota,
            avaliacao_comentario.data_criacao, avaliacao_comentario.id_usuario, avaliacao_comentario.id_evento,
            avaliacao_comentario.editado_em,
            participante.nome AS usuario FROM avaliacao_comentario
     INNER JOIN participante ON participante.id = avaliacao_comentario.id_usuario
     WHERE avaliacao_comentario.tipo_conta = 'participante' AND avaliacao_comentario.id_evento = ?
     ORDER BY avaliacao_comentario.id_comentario DESC"
);
$stmt->bind_param("i", $id_evento);
$stmt->execute();
$resultado = $stmt->get_result();
$comentarios = $resultado->fetch_all(MYSQLI_ASSOC);

// Marca os comentários de quem está logado (só neles aparecem Alterar e Excluir)
$usuario = usuario_logado();
foreach ($comentarios as &$comentario) {
    $comentario['meu'] = $usuario !== null && $usuario['tipo'] === 'participante'
        && (int) $comentario['id_usuario'] === $usuario['id'];
}
unset($comentario);

// Só participante tem formulário; os demais apenas visualizam, sem aviso
$participante = $usuario !== null && $usuario['tipo'] === 'participante';
$motivo = $participante ? motivo_nao_pode_comentar($conexao, $usuario, $id_evento) : null;

echo json_encode([
    'status' => count($comentarios) > 0 ? 'ok' : 'nok',
    'mensagem_retorno' => count($comentarios) > 0 ? 'Sucesso, consulta efetuada.' : 'Não há registros',
    'data' => $comentarios,
    'pode_comentar' => $participante && $motivo === null,
    'motivo' => $motivo
]);

$stmt->close();
$conexao->close();
?>

<?php
session_start();
include_once('conexao.php');
require_once __DIR__ . '/regras_comentario.php';
include_once('../../php/usuario_logado.php');
include_once('../../crud_admin/php/banimentos.php');
header("Content-type:application/json;charset:utf-8");

function responder($status, $mensagem, $data = []) {
    echo json_encode([
        'status' => $status,
        'mensagem_retorno' => $mensagem,
        'data' => $data
    ]);
    exit;
}

$texto = trim($_POST['texto'] ?? '');
$id_evento = filter_input(INPUT_POST, 'id_evento', FILTER_VALIDATE_INT);
$nota = filter_input(INPUT_POST, 'nota', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$usuario = usuario_logado();
if($usuario == null){
    responder('nok', 'Faça login para comentar.');
}
if($usuario['tipo'] !== 'participante'){
    responder('nok', 'Organizadores só podem visualizar os comentários.');
}
exigir_conta_nao_banida($conexao, $usuario['tipo'], $usuario['id']);
$tipo_conta = $usuario['tipo'];
$id_usuario = $usuario['id'];

if($texto === ''){
    responder('nok', 'É necessário preencher todos os campos.');
}
if(!$nota){
    responder('nok', 'Escolha uma nota de 1 a 5.');
}
if(!$id_evento){
    responder('nok', 'Evento não encontrado.');
}

// Trava por participante e evento: dois envios ao mesmo tempo não geram dois comentários
$conexao->begin_transaction();
$trava = $conexao->prepare('SELECT pg_advisory_xact_lock(?, ?)');
$trava->bind_param('ii', $id_usuario, $id_evento);
$trava->execute();

$motivo = motivo_nao_pode_comentar($conexao, $usuario, $id_evento);
if($motivo !== null){
    $conexao->rollback();
    responder('nok', $motivo);
}

$stmt = $conexao->prepare(
    "INSERT INTO avaliacao_comentario (texto, nota, data_criacao, tipo_conta, id_usuario, id_evento)
     VALUES (?, ?, NOW(), ?, ?, ?)"
);
if(!$stmt){
    responder('nok', 'Erro ao preparar comentário: ' . $conexao->error);
}

$stmt->bind_param("sisii", $texto, $nota, $tipo_conta, $id_usuario, $id_evento);
if(!$stmt->execute()){
    $erro = $stmt->error;
    $stmt->close();
    responder('nok', 'Erro ao adicionar comentário: ' . $erro);
}

$id_comentario = $stmt->insert_id;
$stmt->close();
$conexao->commit();
$conexao->close();

responder('ok', 'Comentário adicionado com sucesso.', ['insert_id' => $id_comentario]);
?>

<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

header('Content-Type: application/json');

if (isset($_SESSION['partida_id']) && isset($_GET['modo'])) {
    $modo = $_GET['modo'];
    $partida_id = $_SESSION['partida_id'];

    $stmt = $pdo->prepare("UPDATE partidas SET modo_vitoria = ? WHERE id = ?");
    if ($stmt->execute([$modo, $partida_id])) {
        echo json_encode(['sucesso' => true, 'modo' => $modo]);
    } else {
        echo json_encode(['erro' => 'Erro ao atualizar banco']);
    }
} else {
    echo json_encode(['erro' => 'Dados insuficientes']);
}

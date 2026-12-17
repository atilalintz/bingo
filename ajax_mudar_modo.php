<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

header('Content-Type: application/json');

if (isset($_SESSION['partida_id']) && isset($_GET['modo'])) {
    $modo = $_GET['modo'];
    $partida_id = $_SESSION['partida_id'];

    // So aceita os modos validos.
    if (!in_array($modo, ['cheia', 'linha', 'coluna', 'diagonal'], true)) {
        echo json_encode(['erro' => 'Modo de vitória inválido.']);
        exit;
    }
    // Nao troca o modo enquanto ha um bingo pendente.
    $stmtSt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmtSt->execute([$partida_id]);
    if ($stmtSt->fetchColumn() !== 'aberta') {
        echo json_encode(['erro' => 'Resolva o bingo antes de trocar o modo de vitória.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE partidas SET modo_vitoria = ? WHERE id = ?");
    if ($stmt->execute([$modo, $partida_id])) {
        echo json_encode(['sucesso' => true, 'modo' => $modo]);
    } else {
        echo json_encode(['erro' => 'Erro ao atualizar banco']);
    }
} else {
    echo json_encode(['erro' => 'Dados insuficientes']);
}

<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . '/lib/auth.php';
$partida_id = exigir_host($pdo);

header('Content-Type: application/json');

// ligado=1 marca o modo Honra ao Merito; ligado=0 desmarca.
$ligado = (isset($_GET['ligado']) && $_GET['ligado'] === '1') ? 1 : 0;

try {
    $stmtSt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmtSt->execute([$partida_id]);
    // Nao desmarca com bingo pendente: ficaria um bingo sem premio para entregar.
    if ($ligado === 0 && $stmtSt->fetchColumn() !== 'aberta') {
        echo json_encode(['erro' => 'Resolva o bingo antes de desmarcar Honra ao Mérito.']);
        exit;
    }

    $pdo->prepare("UPDATE partidas SET honra_merito = ? WHERE id = ?")->execute([$ligado, $partida_id]);
    echo json_encode(['success' => true, 'honra' => $ligado]);
} catch (Exception $e) {
    echo json_encode(['erro' => 'Não foi possível alterar o modo Honra ao Mérito.']);
}

<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . '/lib/auth.php';
$partida_id = exigir_host($pdo);

header('Content-Type: application/json');

// ligado=1 marca o modo Honra ao Merito (e desativa o premio ativo); ligado=0 desmarca.
$ligado = (isset($_GET['ligado']) && $_GET['ligado'] === '1') ? 1 : 0;

try {
    $stmtSt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmtSt->execute([$partida_id]);
    // Nao altera com bingo pendente: desmarcar deixaria o bingo sem premio e marcar desativaria o premio que sera entregue.
    if ($stmtSt->fetchColumn() !== 'aberta') {
        echo json_encode(['erro' => 'Resolva o bingo antes de alterar a Honra ao Mérito.']);
        exit;
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE partidas SET honra_merito = ? WHERE id = ?")->execute([$ligado, $partida_id]);
    if ($ligado === 1) {
        // Honra ao Merito e premio ativo nao valem ao mesmo tempo: o premio ativo volta a pendente.
        $pdo->prepare("UPDATE premios SET status = 'pendente' WHERE partida_id = ? AND status = 'em_jogo'")->execute([$partida_id]);
    }
    $pdo->commit();
    echo json_encode(['success' => true, 'honra' => $ligado]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(['erro' => 'Não foi possível alterar o modo Honra ao Mérito.']);
}

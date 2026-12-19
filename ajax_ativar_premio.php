<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

header('Content-Type: application/json');

$partida_id = $_SESSION['partida_id'] ?? null;
$premio_id = $_GET['id'] ?? null;

if (!$partida_id || !$premio_id) {
    echo json_encode(['success' => false, 'erro' => 'Dados inválidos']);
    exit;
}

// Nao troca o premio ativo enquanto ha um bingo pendente (senao o premio entregue seria outro).
$stmtSt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
$stmtSt->execute([$partida_id]);
if ($stmtSt->fetchColumn() !== 'aberta') {
    echo json_encode(['success' => false, 'erro' => 'Resolva o bingo antes de trocar o prêmio.']);
    exit;
}

// Verifica se o prêmio existe nessa partida
$stmt = $pdo->prepare("
    SELECT id FROM premios 
    WHERE id = ? AND partida_id = ?
");
$stmt->execute([$premio_id, $partida_id]);

if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'erro' => 'Prêmio não encontrado']);
    exit;
}

// 1. Desativa todos os outros prêmios da partida
$pdo->prepare("
    UPDATE premios 
    SET status = 'pendente' 
    WHERE partida_id = ? 
    AND status = 'em_jogo'
")->execute([$partida_id]);

// 2. Ativa o prêmio escolhido
$pdo->prepare("
    UPDATE premios 
    SET status = 'em_jogo' 
    WHERE id = ? AND partida_id = ?
")->execute([$premio_id, $partida_id]);

// 3. Premio ativo e Honra ao Merito nao valem ao mesmo tempo: desmarca a Honra.
$pdo->prepare("UPDATE partidas SET honra_merito = 0 WHERE id = ?")->execute([$partida_id]);

echo json_encode(['success' => true, 'honra' => 0]);

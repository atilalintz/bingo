<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

$partida_id = $_SESSION['partida_id'] ?? null;
$nome = $_GET['nome'] ?? '';

if ($partida_id && !empty($nome)) {
    $stmt = $pdo->prepare("INSERT INTO premios (partida_id, nome_premio, status) VALUES (?, ?, 'pendente')");
    $stmt->execute([$partida_id, $nome]);
    $novo_id = $pdo->lastInsertId();

    // Se nao ha premio ativo e a partida esta aberta, o premio cadastrado ja entra em jogo.
    $stmtAtivo = $pdo->prepare("SELECT COUNT(*) FROM premios WHERE partida_id = ? AND status = 'em_jogo'");
    $stmtAtivo->execute([$partida_id]);
    $stmtSt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmtSt->execute([$partida_id]);
    $ativado = false;
    if ((int)$stmtAtivo->fetchColumn() === 0 && $stmtSt->fetchColumn() === 'aberta') {
        $pdo->prepare("UPDATE premios SET status = 'em_jogo' WHERE id = ?")->execute([$novo_id]);
        $ativado = true;
        // Premio ativo e Honra ao Merito nao valem ao mesmo tempo: desmarca a Honra.
        $pdo->prepare("UPDATE partidas SET honra_merito = 0 WHERE id = ?")->execute([$partida_id]);
    }

    echo json_encode(['success' => true, 'ativado' => $ativado]);
}

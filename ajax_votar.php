<?php
session_start();
require_once 'config/db.php';

header('Content-Type: application/json');

try {
    // 🔹 valida sessão
    if (!isset($_SESSION['usuario_id'], $_SESSION['partida_id'])) {
        throw new Exception("Sessão inválida");
    }

    $jogador_id = $_SESSION['usuario_id'];
    $partida_id = $_SESSION['partida_id'];

    // 🔹 valida entrada
    $tipo = $_GET['tipo'] ?? '';

    if (!in_array($tipo, ['dividir', 'sorteio'])) {
        throw new Exception("Voto inválido");
    }

    // 🔹 normaliza valor
    $tipo = ($tipo === 'sorteio') ? 'pedra_maior' : 'dividir';

    // 🔹 impede voto duplicado (1 voto por jogador)
    $stmt = $pdo->prepare("
        SELECT id FROM votos 
        WHERE jogador_id = ? AND partida_id = ?
    ");
    $stmt->execute([$jogador_id, $partida_id]);

    if ($stmt->fetch()) {
        throw new Exception("Você já votou");
    }

    // 🔹 grava voto
    $stmt = $pdo->prepare("
        INSERT INTO votos (partida_id, jogador_id, voto) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$partida_id, $jogador_id, $tipo]);

    echo json_encode(['ok' => true]);

} catch (Exception $e) {
    echo json_encode(['erro' => $e->getMessage()]);
}

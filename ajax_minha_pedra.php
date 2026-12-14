<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['partida_id']) || !isset($_SESSION['usuario_id'])) {
    echo json_encode(['pedra' => null]);
    exit;
}

$partida_id = $_SESSION['partida_id'];
$jogador_id = $_SESSION['usuario_id'];

$stmt = $pdo->prepare("
    SELECT numero_pedra 
    FROM desempate 
    WHERE partida_id = ? AND jogador_id = ?
");
$stmt->execute([$partida_id, $jogador_id]);

$pedra = $stmt->fetchColumn();

echo json_encode(['pedra' => $pedra]);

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
    echo json_encode(['success' => true]);
}

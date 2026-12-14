<?php
require_once 'config/db.php';
session_start();

if (isset($_SESSION['partida_id']) && isset($_SESSION['is_host'])) {
    $partida_id = $_SESSION['partida_id'];

    // Muda o status para 'finalizada' para ela sumir da lista de ativas
    $stmt = $pdo->prepare("UPDATE partidas SET status = 'finalizada' WHERE id = ?");
    $stmt->execute([$partida_id]);

    // Limpa a sessão para segurança
    unset($_SESSION['partida_id']);
    unset($_SESSION['is_host']);
}

header("Location: index.php");
exit;

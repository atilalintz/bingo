<?php
require_once 'config/db.php';
session_start();

if (isset($_SESSION['jogador_id'])) {
    $stmt = $pdo->prepare("DELETE FROM jogadores WHERE id = ?");
    $stmt->execute([$_SESSION['jogador_id']]);
}

session_destroy();
header("Location: index.php");

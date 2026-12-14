<?php
require_once 'config/db.php';
session_start();

// Supondo que você guardou o ID do jogador na sessão como 'usuario_id'
if (isset($_SESSION['usuario_id'])) {
    $stmt = $pdo->prepare("UPDATE jogadores SET ultimo_clique = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    echo json_encode(['status' => 'online']);
}

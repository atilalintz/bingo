<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

$partida_id = $_SESSION['partida_id'] ?? 0;

if (!$partida_id) {
    echo json_encode([]);
    exit;
}

try {
    // 1. Buscamos os nomes dos jogadores
    // Dica: Se o NOW() não funcionar bem, use a lógica de segundos ou remova o WHERE temporariamente para testar
    $stmt = $pdo->prepare("
        SELECT nome 
        FROM jogadores 
        WHERE partida_id = ? 
        AND ultima_atividade > (NOW() - INTERVAL 60 SECOND)
        ORDER BY nome ASC
    ");
    $stmt->execute([$partida_id]);
    
    // Captura todos os nomes em um array simples de strings
    $jogadores = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode($jogadores);

} catch (Exception $e) {
    echo json_encode([]);
}

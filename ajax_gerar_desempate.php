<?php
require_once 'config/db.php';
session_start();

$partida_id = $_SESSION['partida_id'];

// 1. Limpa desempates antigos
$pdo->prepare("DELETE FROM desempate WHERE partida_id = ?")->execute([$partida_id]);

// 2. Busca quem ganhou (marcado na tabela cartelas)
$stmt = $pdo->prepare("SELECT jogador_id FROM cartelas WHERE partida_id = ? AND ganhou = 1");
$stmt->execute([$partida_id]);
$vencedores = $stmt->fetchAll();

foreach ($vencedores as $v) {
    $pedra = rand(1, 75); 
    $pdo->prepare("INSERT INTO desempate (partida_id, jogador_id, numero_pedra) VALUES (?, ?, ?)")
        ->execute([$partida_id, $v->jogador_id, $pedra]);
}

echo json_encode(['sucesso' => true]);

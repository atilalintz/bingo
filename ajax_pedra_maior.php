<?php
require_once 'config/db.php';
session_start();

// Pega os IDs dos ganhadores da partida atual
$stmt = $pdo->prepare("SELECT j.nome, j.id FROM jogadores j JOIN cartelas c ON j.id = c.jogador_id WHERE c.partida_id = ? AND c.ganhou = 1");
$stmt->execute([$_SESSION['partida_id']]);
$ganhadores = $stmt->fetchAll();

$resultado = [];
foreach ($ganhadores as $g) {
    $resultado[] = [
        'nome' => $g->nome,
        'pedra' => rand(1, 75) // Sorteia uma pedra de desempate
    ];
}

// Ordena para saber quem ganhou a pedra maior
usort($resultado, function($a, $b) { return $b['pedra'] <=> $a['pedra']; });

echo json_encode($resultado);

<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['partida_id'])) {
    echo json_encode(['dividir' => 0, 'sorteio' => 0]);
    exit;
}

$partida_id = $_SESSION['partida_id'];

// 1. Buscamos os votos na tabela 'votos' (onde o ajax_votar.php salva)
// 2. Contamos 'pedra_maior' como o 'sorteio' que o Host espera
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN voto = 'dividir' THEN 1 ELSE 0 END) as total_dividir,
        SUM(CASE WHEN voto = 'pedra_maior' THEN 1 ELSE 0 END) as total_sorteio
    FROM votos 
    WHERE partida_id = ?
");
$stmt->execute([$partida_id]);
$votos = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'dividir' => (int)($votos['total_dividir'] ?? 0),
    'sorteio' => (int)($votos['total_sorteio'] ?? 0)
]);

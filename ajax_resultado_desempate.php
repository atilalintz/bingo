<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

$partida_id = $_SESSION['partida_id'];

// Busca os nomes dos jogadores e suas respectivas pedras sorteadas
$stmt = $pdo->prepare("
    SELECT j.nome, d.numero_pedra 
    FROM desempate d
    JOIN jogadores j ON d.jogador_id = j.id
    WHERE d.partida_id = ?
    ORDER BY d.numero_pedra DESC
");
$stmt->execute([$partida_id]);
$resultados = $stmt->fetchAll();

if (!$resultados) {
    echo json_encode(['erro' => 'Nenhum dado de desempate encontrado']);
    exit;
}

// O primeiro da lista (ORDER BY DESC) é o vencedor
$vencedor_nome = $resultados[0]->nome;
$vencedor_pedra = $resultados[0]->numero_pedra;

echo json_encode([
    'vencedor' => $vencedor_nome,
    'pedra_vencedora' => $vencedor_pedra,
    'ranking' => $resultados // Lista completa para o Host ver todos
]);

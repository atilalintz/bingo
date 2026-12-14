<?php
require_once 'config/db.php';
session_start();

// Validação de Segurança: Somente o Host pode alterar o prêmio
if (!isset($_SESSION['is_host']) || $_SESSION['is_host'] !== true || !isset($_SESSION['partida_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['erro' => 'Acesso negado ou sessão expirada.']);
    exit;
}

$partida_id = $_SESSION['partida_id'];
$novo_premio = isset($_GET['premio']) ? trim($_GET['premio']) : '';

try {
    // Atualiza o campo premio_atual na tabela partidas
    $stmt = $pdo->prepare("UPDATE partidas SET premio_atual = ? WHERE id = ?");
    $stmt->execute([$novo_premio, $partida_id]);

    header('Content-Type: application/json');
    echo json_encode(['sucesso' => true, 'premio' => $novo_premio]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['erro' => 'Erro ao salvar no banco: ' . $e->getMessage()]);
}

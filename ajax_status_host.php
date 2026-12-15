<?php
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

if (ob_get_length()) ob_clean();
header('Content-Type: application/json');

try {
    $partida_id = $_SESSION['partida_id'] ?? 0;

    if (!$partida_id) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Sessão inválida']);
        exit;
    }

    // 1. STATUS DA PARTIDA
    $stmt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmt->execute([$partida_id]);
    $partida = $stmt->fetch(PDO::FETCH_OBJ);

    if (!$partida) {
        echo json_encode(['status' => 'partida_nao_encontrada']);
        exit;
    }

    // 2. BUSCA UNIFICADA (Ajustada para ser mais precisa nos IDs)
    // Adicionamos um IFNULL para garantir que campos vazios não quebrem o JSON
    $stmtV = $pdo->prepare("
        SELECT 
            j.nome, 
            j.id as jogador_id,
            IFNULL(v.voto, '') as voto,
            IFNULL(d.numero_pedra, 0) as numero_pedra
        FROM cartelas c
        JOIN jogadores j ON j.id = c.jogador_id
        LEFT JOIN votos v ON v.jogador_id = j.id AND v.partida_id = ?
        LEFT JOIN desempate d ON d.jogador_id = j.id AND d.partida_id = ?
        WHERE c.partida_id = ? AND c.ganhou = 1
        GROUP BY j.id
    ");
    // Passamos o partida_id 3 vezes para preencher os '?' da query
    $stmtV->execute([$partida_id, $partida_id, $partida_id]);
    $vencedores_detalhes = $stmtV->fetchAll(PDO::FETCH_ASSOC);

    // 3. CONTAR SORTEADOS
    $stmtS = $pdo->prepare("SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id = ?");
    $stmtS->execute([$partida_id]);
    $total_sorteados = (int)$stmtS->fetchColumn();

    echo json_encode([
        'status_partida'   => $partida->status,
        'total_vencedores' => count($vencedores_detalhes),
        'vencedores'       => array_column($vencedores_detalhes, 'nome'),
        'votos_detalhes'   => $vencedores_detalhes,
        'total_sorteados'  => $total_sorteados
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}

<?php
require_once 'config/db.php';
session_start();

// 1. Validação de segurança
if (!isset($_SESSION['is_host']) || !isset($_SESSION['partida_id'])) {
    die("Acesso negado.");
}

$partida_id = (int)$_SESSION['partida_id'];

try {
    $pdo->beginTransaction();

    // 2. Limpa o globo (números sorteados)
    $stmt = $pdo->prepare("DELETE FROM numeros_sorteados WHERE partida_id = ?");
    $stmt->execute([$partida_id]);

    // 3. Limpa a tabela de pedras do desempate
    $stmt = $pdo->prepare("DELETE FROM desempate WHERE partida_id = ?");
    $stmt->execute([$partida_id]);

    // 4. LIMPAR A TABELA DE VOTOS (Obrigatório para o modal não vir preenchido)
    $stmt = $pdo->prepare("DELETE FROM votos WHERE partida_id = ?");
    $stmt->execute([$partida_id]);

    // 5. Reseta os votos e status na tabela de jogadores
    $stmt = $pdo->prepare("UPDATE jogadores SET voto_desempate = NULL WHERE partida_id = ?");
    $stmt->execute([$partida_id]);

    // 6. Reseta as vitórias nas cartelas (Essencial para novos Bingos)
    $stmt = $pdo->prepare("UPDATE cartelas SET ganhou = 0, modos_ganhos = '' WHERE partida_id = ?");
    $stmt->execute([$partida_id]);

    // 7. Reseta a partida principal (status e contadores)
    $stmt = $pdo->prepare("UPDATE partidas SET status = 'aberta', voto_dividir = 0, voto_sorteio = 0 WHERE id = ?");
    $stmt->execute([$partida_id]);

    $pdo->commit();
    
    // Redireciona de volta para o painel principal
    header("Location: sala_host.php?reset=sucesso"); 
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Erro ao resetar partida: " . $e->getMessage());
}

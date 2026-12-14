<?php
require_once 'config/db.php';
session_start();

$partida_id = $_SESSION['partida_id'] ?? null;

if (!$partida_id) {
    die("Erro: ID da partida não encontrado na sessão. Entre na sala novamente.");
}

try {
    // 1. Força o status para aberta
    $pdo->prepare("UPDATE partidas SET status = 'aberta' WHERE id = ?")->execute([$partida_id]);

    // 2. Limpa dados de vitorias pendentes que travam o sorteio
    $pdo->prepare("DELETE FROM votos WHERE partida_id = ?")->execute([$partida_id]);
    $pdo->prepare("DELETE FROM desempate WHERE partida_id = ?")->execute([$partida_id]);
    $pdo->prepare("UPDATE cartelas SET ganhou = 0 WHERE partida_id = ?")->execute([$partida_id]);

    echo "<h2>✅ Sistema Destravado!</h2>";
    echo "<p>O status foi resetado para 'aberta' e as travas de vitória foram removidas.</p>";
    echo "<a href='sala_host.php'>Voltar para a Sala</a>";

} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

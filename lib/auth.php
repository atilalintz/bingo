<?php
// lib/auth.php - verificacoes de autorizacao compartilhadas.

// Garante que quem chama e o HOST da sala da sessao. Senao, responde 403 e encerra.
function exigir_host(PDO $pdo): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
    $partida_id = (int)($_SESSION['partida_id'] ?? 0);

    $ok = false;
    if ($usuario_id > 0 && $partida_id > 0) {
        // A fonte da verdade e o banco, nao a sessao.
        $stmt = $pdo->prepare("SELECT host_id FROM partidas WHERE id = ?");
        $stmt->execute([$partida_id]);
        $host_id = $stmt->fetchColumn();
        $ok = ($host_id !== false && (int)$host_id === $usuario_id);
    }

    if (!$ok) {
        if (ob_get_length()) { ob_clean(); }
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['erro' => 'Apenas o host pode fazer isso']);
        exit;
    }

    return $partida_id;
}

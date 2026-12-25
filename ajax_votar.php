<?php
session_start();
require_once 'config/db.php';

header('Content-Type: application/json');

try {
    // Valida a sessao
    if (!isset($_SESSION['usuario_id'], $_SESSION['partida_id'])) {
        throw new Exception("Sessão inválida");
    }

    $jogador_id = (int)$_SESSION['usuario_id'];
    $partida_id = (int)$_SESSION['partida_id'];

    // Valida a entrada
    $tipo = $_GET['tipo'] ?? '';
    if (!in_array($tipo, ['dividir', 'sorteio'], true)) {
        throw new Exception("Voto inválido");
    }
    $tipo = ($tipo === 'sorteio') ? 'pedra_maior' : 'dividir';

    // So se vota quando ha um bingo para decidir
    $stmt = $pdo->prepare("SELECT status FROM partidas WHERE id = ?");
    $stmt->execute([$partida_id]);
    if ($stmt->fetchColumn() !== 'bingo') {
        throw new Exception("Não há bingo para decidir agora.");
    }

    // So quem fez bingo vota
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cartelas WHERE partida_id = ? AND jogador_id = ? AND ganhou = 1");
    $stmt->execute([$partida_id, $jogador_id]);
    if ((int)$stmt->fetchColumn() === 0) {
        throw new Exception("Só quem fez bingo pode votar.");
    }

    // 1 voto por jogador (o UNIQUE do banco garante tambem contra requisicoes simultaneas)
    $stmt = $pdo->prepare("SELECT id FROM votos WHERE jogador_id = ? AND partida_id = ?");
    $stmt->execute([$jogador_id, $partida_id]);
    if ($stmt->fetch()) {
        throw new Exception("Você já votou");
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO votos (partida_id, jogador_id, voto) VALUES (?, ?, ?)");
        $stmt->execute([$partida_id, $jogador_id, $tipo]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new Exception("Você já votou");
        }
        throw $e;
    }

    echo json_encode(['ok' => true]);

} catch (PDOException $e) {
    echo json_encode(['erro' => 'Erro ao registrar o voto.']);
} catch (Exception $e) {
    echo json_encode(['erro' => $e->getMessage()]);
}

<?php
require_once 'config/db.php';
require_once __DIR__ . '/lib/pedras.php';
session_start();

$usuario_id = $_SESSION['usuario_id'] ?? null;
$partida_id = $_SESSION['partida_id'] ?? ($_GET['partida_id'] ?? null);
$acao_manual = $_GET['acao'] ?? null;

if (!$partida_id || !$usuario_id) {
    header("Location: index.php?erro=sessao_invalida");
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtP = $pdo->prepare("SELECT host_id, status, honra_merito FROM partidas WHERE id = ?");
    $stmtP->execute([$partida_id]);
    $partida = $stmtP->fetch(PDO::FETCH_OBJ);

    if (!$partida || (int)$partida->host_id !== (int)$usuario_id) {
        throw new Exception("Acesso negado.");
    }

    $stmtPremio = $pdo->prepare("SELECT id FROM premios WHERE partida_id = ? AND status = 'em_jogo' LIMIT 1");
    $stmtPremio->execute([$partida_id]);
    $premio_id = $stmtPremio->fetchColumn();

    // Modo Honra ao Merito: sem premio ativo, o bingo premia a "Honra ao Merito".
    if (!$premio_id && !empty($partida->honra_merito)) {
        $pdo->prepare("INSERT INTO premios (partida_id, nome_premio, status) VALUES (?, 'Honra ao Mérito', 'em_jogo')")->execute([$partida_id]);
        $premio_id = $pdo->lastInsertId();
    }

    if (!$premio_id) throw new Exception("Nenhum premio em jogo.");

    // Busca Vencedores
    $stmtVenc = $pdo->prepare("SELECT jogador_id FROM cartelas WHERE partida_id = ? AND ganhou = 1");
    $stmtVenc->execute([$partida_id]);
    $vencedores = $stmtVenc->fetchAll(PDO::FETCH_COLUMN);

    if (empty($vencedores)) throw new Exception("Nao ha vencedores no banco.");

    if ($partida->status === 'desempate') {
        $stmtD = $pdo->prepare("SELECT jogador_id FROM desempate WHERE partida_id = ? ORDER BY numero_pedra DESC LIMIT 1");
        $stmtD->execute([$partida_id]);
        $ganhador_id = $stmtD->fetchColumn();
        
        finalizarRodada($pdo, $partida_id, $premio_id, [$ganhador_id]);
        $msg = "PremioEntregueDesempate";
    } 
    else {
        $acao = $acao_manual;
        if (!$acao) {
            // Lógica de votos... (mantida)
            $stmtV = $pdo->prepare("SELECT voto, COUNT(*) as total FROM votos WHERE partida_id = ? GROUP BY voto");
            $stmtV->execute([$partida_id]);
            $votos = $stmtV->fetchAll(PDO::FETCH_ASSOC);
            $contagem = ['dividir' => 0, 'pedra_maior' => 0];
            foreach ($votos as $v) {
                $tipo = ($v['voto'] === 'sorteio' || $v['voto'] === 'pedra_maior') ? 'pedra_maior' : 'dividir';
                $contagem[$tipo] += $v['total'];
            }
            $acao = ($contagem['pedra_maior'] >= $contagem['dividir'] && $contagem['pedra_maior'] > 0) ? 'pedra_maior' : 'dividir';
        }

        if ($acao === 'dividir') {
            finalizarRodada($pdo, $partida_id, $premio_id, $vencedores);
            $msg = "PremioDividido";
        } else {
            // Iniciar Desempate
            $pdo->prepare("DELETE FROM desempate WHERE partida_id = ?")->execute([$partida_id]);
            $pedras = gerar_pedras_distintas(count($vencedores));
            foreach (array_values($vencedores) as $i => $id_jog) {
                $num = $pedras[$i];
                $pdo->prepare("INSERT INTO desempate (partida_id, jogador_id, numero_pedra) VALUES (?, ?, ?)")
                    ->execute([$partida_id, $id_jog, $num]);
            }
            $pdo->prepare("UPDATE partidas SET status = 'desempate' WHERE id = ?")->execute([$partida_id]);
            $msg = "DesempateIniciado";
        }
    }

    $pdo->commit();
    header("Location: sala_host.php?msg=$msg&id=$partida_id");
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header("Location: sala_host.php?erro=" . urlencode($e->getMessage()) . "&id=$partida_id");
    exit;
}

function finalizarRodada($pdo, $partida_id, $premio_id, $vencedores_ids) {
    if (empty($vencedores_ids)) return;

    // BUSCA OS NOMES (Ajuste: Verifique se sua tabela é 'jogadores' ou 'usuarios')
    $in = str_repeat('?,', count($vencedores_ids) - 1) . '?';
    $stmtN = $pdo->prepare("SELECT nome FROM jogadores WHERE id IN ($in)");
    $stmtN->execute($vencedores_ids);
    $nomes_array = $stmtN->fetchAll(PDO::FETCH_COLUMN);
    $todos_nomes = implode(', ', $nomes_array);

    // SALVA NA COLUNA NOVA 'ganhadores_nomes'
    $stmt = $pdo->prepare("UPDATE premios SET status = 'entregue', ganhador_id = ?, ganhadores_nomes = ?, data_ganho = NOW() WHERE id = ?");
    $stmt->execute([$vencedores_ids[0], $todos_nomes, $premio_id]);

    // REGRA: quem recebeu o premio nao ganha de novo neste mesmo modo de vitoria.
    $stmtM = $pdo->prepare("SELECT modo_vitoria FROM partidas WHERE id = ?");
    $stmtM->execute([$partida_id]);
    $modo_atual = $stmtM->fetchColumn() ?: 'cheia';
    $stmtMG = $pdo->prepare("UPDATE cartelas SET modos_ganhos = CONCAT_WS(',', NULLIF(modos_ganhos, ''), ?) WHERE partida_id = ? AND jogador_id IN ($in)");
    $stmtMG->execute(array_merge([$modo_atual, $partida_id], $vencedores_ids));

    // LIMPEZA
    $pdo->prepare("DELETE FROM votos WHERE partida_id = ?")->execute([$partida_id]);
    $pdo->prepare("DELETE FROM desempate WHERE partida_id = ?")->execute([$partida_id]);
    $pdo->prepare("UPDATE cartelas SET ganhou = 0 WHERE partida_id = ?")->execute([$partida_id]);
    $pdo->prepare("UPDATE partidas SET status = 'aberta' WHERE id = ?")->execute([$partida_id]);
}

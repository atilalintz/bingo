<?php
ob_start(); 
require_once 'config/db.php';
session_start();
require_once __DIR__ . "/lib/auth.php";
exigir_host($pdo);

header('Content-Type: application/json');

function formatarComLetra($num) {
    if (!$num || $num == 0) return "--"; 
    if ($num <= 15) return "B-" . $num; // Adicionado o "-"
    if ($num <= 30) return "I-" . $num; // Adicionado o "-"
    if ($num <= 45) return "N-" . $num; // Adicionado o "-"
    if ($num <= 60) return "G-" . $num; // Adicionado o "-"
    if ($num <= 75) return "O-" . $num; // Adicionado o "-"
    return $num;
}

try {
    if (!isset($_SESSION['partida_id'])) {
        throw new Exception("Sessão expirada");
    }
    
    $partida_id = $_SESSION['partida_id'];

    // 1. Buscar dados da partida
    $stmt = $pdo->prepare("SELECT status, modo_vitoria, honra_merito FROM partidas WHERE id = ?");
    $stmt->execute([$partida_id]);
    $partida = $stmt->fetch(PDO::FETCH_OBJ);

    // Trava: Só sorteia se estiver 'aberta'. 
    // Se estiver em 'vitoria_pendente' ou 'vitoria_confirmada', o sorteio para.
    if (!$partida || $partida->status !== 'aberta') {
        throw new Exception("Aguardando resolução do bingo...");
    }

    // Trava: so sorteia se houver um premio ativo (em_jogo).
    $stmtPr = $pdo->prepare("SELECT SUM(status = 'em_jogo') AS ativos, SUM(status = 'pendente') AS pendentes, COUNT(*) AS total FROM premios WHERE partida_id = ?");
    $stmtPr->execute([$partida_id]);
    $pr = $stmtPr->fetch(PDO::FETCH_OBJ);
    if ((int)$pr->ativos === 0 && empty($partida->honra_merito)) {
        if ((int)$pr->total === 0) {
            throw new Exception("Cadastre e ative um prêmio, ou marque Honra ao Mérito, para começar o sorteio.");
        }
        if ((int)$pr->pendentes > 0) {
            throw new Exception("Ative um prêmio ou marque Honra ao Mérito para continuar o sorteio.");
        }
        throw new Exception("Todos os prêmios foram entregues. Cadastre outro prêmio, marque Honra ao Mérito ou finalize a sala.");
    }

    $modo = $partida->modo_vitoria ?? 'cheia';

    // 2. Buscar números já sorteados
    $stmt = $pdo->prepare("SELECT numero FROM numeros_sorteados WHERE partida_id = ?");
    $stmt->execute([$partida_id]);
    $sorteados = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($sorteados) >= 75) {
        throw new Exception("Todas as bolas (1-75) já foram sorteadas.");
    }

    // 3. Sortear novo número único
    do {
        $novo = rand(1, 75);
    } while (in_array($novo, $sorteados));

    // 4. Salvar novo número
    $ordem = count($sorteados) + 1;
    $stmtInsert = $pdo->prepare("INSERT INTO numeros_sorteados (partida_id, numero, ordem) VALUES (?, ?, ?)");
    $stmtInsert->execute([$partida_id, $novo, $ordem]);
    
    // Adiciona o novo número ao array local para a conferência abaixo
    $sorteados[] = (int)$novo;

    // 5. CONFERIR VITÓRIA EM TODAS AS CARTELAS ATIVAS
    // Pula as cartelas que ja ganharam neste modo (regra: nao repete o mesmo modo).
    $stmtC = $pdo->prepare("SELECT c.id, c.numeros, j.nome FROM cartelas c JOIN jogadores j ON c.jogador_id = j.id WHERE c.partida_id = ? AND NOT FIND_IN_SET(?, c.modos_ganhos)");
    $stmtC->execute([$partida_id, $modo]);
    $cartelas = $stmtC->fetchAll(PDO::FETCH_OBJ);

    $vencedores_nomes = [];
    $vencedores_ids = [];

    foreach ($cartelas as $c) {
        $dados_cartela = json_decode($c->numeros, true);
        if (!$dados_cartela) continue;

        $matriz = [];
        $letras = ['B','I','N','G','O'];

        // Monta matriz de conferência
        for ($l = 0; $l < 5; $l++) {
            foreach ($letras as $colIdx => $letra) {
                if ($letra == 'N' && $l == 2) {
                    $matriz[$l][$colIdx] = true; // Centro livre
                } else {
                    $indexBusca = ($letra == 'N' && $l > 2) ? $l - 1 : $l;
                    $valor = $dados_cartela[$letra][$indexBusca] ?? null;
                    $matriz[$l][$colIdx] = in_array((int)$valor, $sorteados);
                }
            }
        }

        $ganhou = false;

        // Verificação por Modo de Jogo
        if ($modo === 'cheia') {
            $ganhou = true;
            foreach ($matriz as $linha) {
                if (in_array(false, $linha, true)) { $ganhou = false; break; }
            }
        } 
        elseif ($modo === 'linha') {
            for ($i = 0; $i < 5; $i++) {
                if (!in_array(false, $matriz[$i], true)) { $ganhou = true; break; }
            }
        } 
        elseif ($modo === 'coluna') {
            for ($i = 0; $i < 5; $i++) {
                $coluna = array_column($matriz, $i);
                if (!in_array(false, $coluna, true)) { $ganhou = true; break; }
            }
        }
        elseif ($modo === 'diagonal') {
            $d1 = [$matriz[0][0], $matriz[1][1], $matriz[2][2], $matriz[3][3], $matriz[4][4]];
            $d2 = [$matriz[0][4], $matriz[1][3], $matriz[2][2], $matriz[3][1], $matriz[4][0]];
            if (!in_array(false, $d1, true) || !in_array(false, $d2, true)) $ganhou = true;
        }

        if ($ganhou) {
            $vencedores_ids[] = $c->id;
            $vencedores_nomes[] = $c->nome;
        }
    }

    // 6. REGISTRAR GANHADORES E ATUALIZAR STATUS
    if (!empty($vencedores_ids)) {
        // Marca as cartelas como vencedoras
        $placeholder = implode(',', array_fill(0, count($vencedores_ids), '?'));
        $stmtWin = $pdo->prepare("UPDATE cartelas SET ganhou = 1 WHERE id IN ($placeholder)");
        $stmtWin->execute($vencedores_ids);

        // Se houver mais de 1 vencedor, exige decisão (empate). Se for 1, apenas confirma.
        $novoStatus = 'bingo'; // 1 ou mais vencedores: bingo pendente ('finalizada' fica so para sala encerrada)
        
        $stmtPartida = $pdo->prepare("UPDATE partidas SET status = ? WHERE id = ?");
        $stmtPartida->execute([$novoStatus, $partida_id]);
    }

    // Limpa o buffer e entrega o JSON
    if (ob_get_length()) ob_clean(); 
    echo json_encode([
        'numero' => (int)$novo, 
        'vencedores_nomes' => !empty($vencedores_nomes) ? $vencedores_nomes : null,
        'bingo' => !empty($vencedores_ids)
    ]);

} catch (Exception $e) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['erro' => $e->getMessage()]);
}

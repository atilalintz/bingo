<?php
ob_start(); 
require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['partida_id'])) {
    ob_clean();
    echo json_encode(['erro' => 'Sessão inválida']);
    exit;
}

$partida_id = $_SESSION['partida_id'];

try {
    // 1. Buscar números sorteados
    $stmtS = $pdo->prepare("SELECT numero FROM numeros_sorteados WHERE partida_id = ? ORDER BY id ASC");
    $stmtS->execute([$partida_id]);
    $sorteados = $stmtS->fetchAll(PDO::FETCH_COLUMN);

    // 2. Buscar informações da partida
    $stmtP = $pdo->prepare("SELECT status, modo_vitoria, honra_merito FROM partidas WHERE id = ?");
    $stmtP->execute([$partida_id]);
    $partida = $stmtP->fetch(PDO::FETCH_OBJ);

    if (!$partida) { throw new Exception("Partida não encontrada"); }

    // 3. BUSCAR PRÊMIO DA NOVA TABELA (Lógica da Fila)
    $stmtPr = $pdo->prepare("
	    SELECT id, nome_premio 
	    FROM premios 
	    WHERE partida_id = ? AND status = 'em_jogo' 
	    LIMIT 1
	");
	$stmtPr->execute([$partida_id]);
	$premio_obj = $stmtPr->fetch(PDO::FETCH_OBJ);

	$premio_atual = $premio_obj ? $premio_obj->nome_premio : (!empty($partida->honra_merito) ? "Honra ao Mérito" : "");
	$premio_id = $premio_obj ? $premio_obj->id : null;

    // 4. Buscar nomes dos vencedores
    $stmtV = $pdo->prepare("
        SELECT j.nome 
        FROM cartelas c 
        JOIN jogadores j ON c.jogador_id = j.id 
        WHERE c.partida_id = ? AND c.ganhou = 1
    ");
    $stmtV->execute([$partida_id]);
    $vencedores = $stmtV->fetchAll(PDO::FETCH_COLUMN);

    // 4b. Ultimo premio entregue (o jogador ve o resultado depois que o host resolve o bingo)
    $stmtUP = $pdo->prepare("SELECT nome_premio, ganhadores_nomes FROM premios WHERE partida_id = ? AND status = 'entregue' ORDER BY data_ganho DESC, id DESC LIMIT 1");
    $stmtUP->execute([$partida_id]);
    $up = $stmtUP->fetch(PDO::FETCH_OBJ);
    $ultimo_premio = $up ? ['nome' => $up->nome_premio, 'ganhadores' => $up->ganhadores_nomes] : null;

    // 5. Texto de Status
    $status_texto = "Sincronizando...";
    $premio_info = !empty($premio_atual) ? " | Prêmio: " . $premio_atual : "";

    switch ($partida->status) {
        case 'aberta':
            $status_texto = (count($sorteados) > 0 ? "Sorteio em andamento!" : "Aguardando início...") . $premio_info;
            break;
        case 'bingo':
            $status_texto = "🏆 BINGO: " . implode(', ', $vencedores) . $premio_info;
            break;
        case 'desempate':
            $status_texto = "🔥 RODADA DE DESEMPATE!";
            break;
        case 'finalizada':
            $status_texto = "🏁 Fim de jogo!";
            break;
    }

    if (count($vencedores) > 0 && $partida->status == 'aberta') {
        $status_texto = "🏆 BINGO: " . implode(', ', $vencedores);
    }

    ob_clean(); 
    echo json_encode([
        'status'       => $partida->status,
        'status_texto' => $status_texto,
        'sorteados'    => $sorteados,
        'vencedores'   => $vencedores,
        'modo'         => $partida->modo_vitoria,
        'premio_atual' => $premio_atual,
        'premio_id'    => $premio_id,
        'ultimo_premio' => $ultimo_premio
    ]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['erro' => $e->getMessage()]);
}

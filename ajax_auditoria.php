<?php
ob_start(); 
require_once 'config/db.php';
session_start();
header('Content-Type: application/json');

try {
    $partida_id = $_SESSION['partida_id'] ?? 0;
    if (!$partida_id) throw new Exception("Sessão inválida");

    // 1. Busca números já sorteados
    $stmt = $pdo->prepare("SELECT numero FROM numeros_sorteados WHERE partida_id = ?");
    $stmt->execute([$partida_id]);
    $sorteados = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Busca o modo de vitória atual da partida
    $stmtModo = $pdo->prepare("SELECT modo_vitoria FROM partidas WHERE id = ?");
    $stmtModo->execute([$partida_id]);
    $partida = $stmtModo->fetch(PDO::FETCH_OBJ);
    $modo = ($partida && isset($partida->modo_vitoria)) ? $partida->modo_vitoria : 'cheia';

    // 3. Busca cartelas e nomes dos jogadores (usando FETCH_OBJ para manter o padrão $reg->nome)
    $stmt = $pdo->prepare("SELECT j.nome, c.numeros FROM cartelas c JOIN jogadores j ON c.jogador_id = j.id WHERE c.partida_id = ?");
    $stmt->execute([$partida_id]);
    $dados = $stmt->fetchAll(PDO::FETCH_OBJ);

    $ranking = [];
    foreach ($dados as $reg) {
        $cartela = json_decode($reg->numeros, true);
        if (!$cartela) continue;

        // Monta matriz 5x5 de BOLEANOS (true se sorteado ou se for o meio)
        $matriz = [];
        $letras = ['B','I','N','G','O'];
        $marcados_reais = 0;

        for ($l = 0; $l < 5; $l++) {
            for ($col = 0; $col < 5; $col++) {
                // O centro (2,2) é o "FREE space"
                if ($l === 2 && $col === 2) {
                    $matriz[$l][$col] = true;
                } else {
                    $num = $cartela[$letras[$col]][$l];
                    $esta_marcado = in_array($num, $sorteados);
                    $matriz[$l][$col] = $esta_marcado;
                    if ($esta_marcado) $marcados_reais++;
                }
            }
        }

        $faltam = 99; // Valor inicial alto

        // Lógica de cálculo conforme o modo
        switch ($modo) {
            case 'cheia':
                // Cartela cheia são 24 números (excluindo o centro)
                $faltam = 24 - $marcados_reais;
                break;

            case 'linha':
                for ($l = 0; $l < 5; $l++) {
                    $vazios = count(array_filter($matriz[$l], function($v) { return !$v; }));
                    if ($vazios < $faltam) $faltam = $vazios;
                }
                break;

            case 'coluna':
                for ($c = 0; $c < 5; $c++) {
                    $col_data = array_column($matriz, $c);
                    $vazios = count(array_filter($col_data, function($v) { return !$v; }));
                    if ($vazios < $faltam) $faltam = $vazios;
                }
                break;

            case 'diagonal':
            case 'Diagonais':
                $d1 = [$matriz[0][0], $matriz[1][1], $matriz[2][2], $matriz[3][3], $matriz[4][4]];
                $d2 = [$matriz[0][4], $matriz[1][3], $matriz[2][2], $matriz[3][1], $matriz[4][0]];
                
                $f1 = count(array_filter($d1, function($v) { return !$v; }));
                $f2 = count(array_filter($d2, function($v) { return !$v; }));
                $faltam = min($f1, $f2);
                break;
        }

        $ranking[] = [
            'nome' => (string)$reg->nome, 
            'faltam' => (int)$faltam,
            'modo' => $modo
        ];
    }

    // Ordena: quem falta MENOS bolas fica no topo
    usort($ranking, function($a, $b) { 
        return $a['faltam'] <=> $b['faltam']; 
    });

    ob_clean(); 
    // Retorna os top 10 para o termômetro do host
    echo json_encode(array_slice($ranking, 0, 10));

} catch (Exception $e) {
    ob_clean(); 
    echo json_encode(["erro" => $e->getMessage()]);
}

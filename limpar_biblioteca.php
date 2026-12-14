<?php
require_once 'config/db.php';

try {
    // 1. Busca todas as cartelas da biblioteca
    $stmt = $pdo->query("SELECT id, dados_json FROM cartelas_biblioteca");
    $cartelas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $atualizadas = 0;

    foreach ($cartelas as $c) {
        $dados = json_decode($c['dados_json'], true);
        
        if (is_array($dados)) {
            // Ordena cada coluna (B, I, N, G, O)
            foreach ($dados as $letra => $valores) {
                if (is_array($valores)) {
                    sort($dados[$letra], SORT_NUMERIC);
                }
            }

            $novo_json = json_encode($dados);

            // Atualiza no banco se a ordem mudou
            if ($novo_json !== $c['dados_json']) {
                $upd = $pdo->prepare("UPDATE cartelas_biblioteca SET dados_json = ? WHERE id = ?");
                $upd->execute([$novo_json, $c['id']]);
                $atualizadas++;
            }
        }
    }

    echo "<h3>Limpeza concluída!</h3>";
    echo "Cartelas organizadas em ordem crescente: $atualizadas";
    echo "<br><a href='index.php'>Voltar para o Início</a>";

} catch (Exception $e) {
    die("Erro na limpeza: " . $e->getMessage());
}

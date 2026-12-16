<?php
session_start();
require_once 'config/db.php';
require_once __DIR__ . '/lib/cartela.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nick = strtoupper(substr(trim($_POST['nick'] ?? ''), 0, 15));
    $numeros = $_POST['numeros'] ?? ''; 

    if (!empty($nick) && !empty($numeros)) {
        // Valida a cartela no servidor antes de guardar na biblioteca publica.
        $numeros = validar_cartela($numeros);
        if ($numeros === null) {
            echo json_encode(['sucesso' => false, 'erro' => 'Cartela inválida']);
            exit;
        }
        try {
            // 1. Conta quantas cartelas esse nick já tem para gerar o número (01, 02...)
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM cartelas_biblioteca WHERE nick_criador LIKE ?");
            $stmtCount->execute([$nick . '-%']);
            $total = $stmtCount->fetchColumn() + 1;
            
            // 2. Cria o nome único da cartela (Ex: JOAO-01)
            $id_cartela = str_pad($total, 2, "0", STR_PAD_LEFT);
            $nome_final_cartela = $nick . "-" . $id_cartela;

            // 3. Insere na biblioteca com o identificador único
            $stmt = $pdo->prepare("INSERT INTO cartelas_biblioteca (nick_criador, nome_cartela, dados_json) VALUES (?, ?, ?)");
            $stmt->execute([$nome_final_cartela, "Personalizada", $numeros]);
            
            echo json_encode(['sucesso' => true, 'id_gerado' => $nome_final_cartela]);
        } catch (Exception $e) {
            echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'Dados incompletos']);
    }
}

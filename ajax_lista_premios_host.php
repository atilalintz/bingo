<?php
// Impede que erros de PHP "sujem" a saída JSON (essencial para o AJAX não quebrar)
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'config/db.php';
session_start();

header('Content-Type: application/json');

try {
    $partida_id = $_SESSION['partida_id'] ?? null;

    if (!$partida_id) {
        echo json_encode([]);
        exit;
    }

    /**
     * SQL CORRIGIDO E ROBUSTO:
     * 1. Usamos CASE para verificar se existe a string de nomes (para casos de divisão).
     * 2. Se a string estiver vazia, tentamos o JOIN tradicional (para casos de ganhador único).
     * 3. Se ambos falharem, retorna '---'.
     */
    $sql = "SELECT 
                p.id, 
                p.nome_premio, 
                p.status, 
                CASE 
                    WHEN p.ganhadores_nomes IS NOT NULL AND p.ganhadores_nomes != '' 
                    THEN p.ganhadores_nomes 
                    ELSE COALESCE(j.nome, '---') 
                END as ganhador_nome
            FROM premios p
            LEFT JOIN jogadores j ON p.ganhador_id = j.id
            WHERE p.partida_id = ?
            ORDER BY p.id ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$partida_id]);
    $premios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retorna os dados para o JavaScript do painel Host
    echo json_encode($premios);

} catch (Exception $e) {
    // Retorna erro 500 com detalhes estruturados para facilitar o seu Debug
    http_response_code(500);
    echo json_encode([
        "status" => "erro",
        "mensagem" => $e->getMessage()
    ]);
}

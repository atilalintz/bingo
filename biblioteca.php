<?php
require_once 'config/db.php';
session_start();

// Função para gerar uma cartela válida seguindo as regras
function gerarEstruturaCartela() {
    $cartela = [];
    $faixas = [
        'B' => [1, 15],
        'I' => [16, 30],
        'N' => [31, 45],
        'G' => [46, 60],
        'O' => [61, 75]
    ];

    foreach ($faixas as $letra => $limites) {
        $numeros = [];
        while (count($numeros) < 5) {
            $n = rand($limites[0], $limites[1]);
            if (!in_array($n, $numeros)) {
                $numeros[] = $n;
            }
        }
        sort($numeros); // Ordena crescente
        $cartela[$letra] = $numeros;
    }
    // O centro da coluna N (índice 2) é LIVRE
    $cartela['N'][2] = "LIVRE"; 
    return $cartela;
}

// Lógica para Salvar Novo Modelo
if (isset($_GET['gerar'])) {
    $novo_nome = "CARTELA " . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    $dados = json_encode(gerarEstruturaCartela());

    $stmt = $pdo->prepare("INSERT INTO cartelas_biblioteca (nome_cartela, dados_json) VALUES (?, ?)");
    $stmt->execute([$novo_nome, $dados]);
    header("Location: biblioteca.php");
    exit;
}

// Buscar modelos existentes
$modelos = $pdo->query("SELECT * FROM cartelas_biblioteca ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Biblioteca de Cartelas</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 8px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; margin-top: 20px; }
        .item { border: 1px solid #ddd; padding: 10px; text-align: center; border-radius: 5px; background: #fff; }
        .btn { background: #1a73e8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
        h1 { color: #333; }
    </style>
</head>
<body>

<div class="container">
    <h1>📚 Biblioteca de Cartelas</h1>
    <p>Crie modelos que ficarão disponíveis para os jogadores.</p>
    
    <a href="?gerar=1" class="btn"> + GERAR NOVO MODELO ALEATÓRIO</a>
    <a href="index.php" style="margin-left:10px; color:#666;">Voltar</a>

    <div class="grid">
        <?php foreach ($modelos as $m): ?>
            <div class="item">
                <strong>ID: <?php echo str_pad($m->id, 3, '0', STR_PAD_LEFT); ?></strong><br>
                <small><?php echo $m->nome_cartela; ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>

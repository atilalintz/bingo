<?php
require_once 'config/db.php';
require_once __DIR__ . '/lib/salas.php';

// Fecha as salas esquecidas (sem atividade ha 12 horas) antes de listar as partidas ativas.
fechar_salas_inativas($pdo);
session_start();

// Busca partidas ativas para reconexão rápida
$stmt = $pdo->query("SELECT id, codigo_sala, status, criado_em FROM partidas WHERE status != 'finalizada' ORDER BY criado_em DESC LIMIT 5");
$partidas_ativas = $stmt->fetchAll(PDO::FETCH_OBJ);

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_host = mb_strtoupper(mb_substr(trim((string)($_POST['nome'] ?? '')), 0, 15, 'UTF-8'), 'UTF-8');
    $codigo_sala = strtoupper(substr(trim((string)($_POST['codigo_manual'] ?? '')), 0, 4));
    // Apelido: letras, numeros, espaco, ponto, hifen, sublinhado (1 a 15). Codigo: 4 letras ou numeros.
    $dados_invalidos = ($nome_host !== '' && !preg_match('/^[\p{L}\p{N} ._-]{1,15}$/u', $nome_host))
                    || ($codigo_sala !== '' && !preg_match('/^[A-Z0-9]{4}$/', $codigo_sala));
    
    if ($dados_invalidos) {
        $erro = "Apelido ou código inválido: o apelido usa só letras, números, espaço, ponto, hífen ou sublinhado; o código tem 4 letras ou números.";
    } elseif (!empty($nome_host) && !empty($codigo_sala)) {
        try {
            $pdo->beginTransaction();

            // 1. Criar a Partida (inicialmente sem host_id para evitar erro de constraint)
            $stmt = $pdo->prepare("INSERT INTO partidas (codigo_sala, status, criado_em, host_id) VALUES (?, 'aberta', NOW(), 0)");
            $stmt->execute([$codigo_sala]);
            $partida_id = $pdo->lastInsertId();

            // 2. Inserir o Jogador na tabela de jogadores
            $stmt = $pdo->prepare("INSERT INTO jogadores (partida_id, nome, is_host) VALUES (?, ?, 1)");
            $stmt->execute([$partida_id, $nome_host]);
            $host_id = $pdo->lastInsertId();

            // 3. VÍNCULO CRUCIAL: Atualiza a partida com o ID real do Host
            $stmt = $pdo->prepare("UPDATE partidas SET host_id = ? WHERE id = ?");
            $stmt->execute([$host_id, $partida_id]);

            $pdo->commit();

            // Configura a sessão
            $_SESSION['usuario_id'] = $host_id;
            $_SESSION['partida_id'] = $partida_id;
            $_SESSION['usuario_nome'] = $nome_host;
            $_SESSION['is_host']    = true;

            header("Location: sala_host.php?id=" . $partida_id);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            // Se o erro for código de sala duplicado
            if ($e->getCode() == 23000) {
                $erro = "Esse código de sala já está em uso.";
            } else {
                $erro = "Erro ao criar sala: " . $e->getMessage();
            }
        }
    } else {
        $erro = "Preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo - Criar Sala</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: white; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .container { width: 100%; max-width: 450px; }
        .box { background: #1e293b; padding: 2rem; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); text-align: center; border: 1px solid #334155; margin-bottom: 20px; }
        h2 { color: #fbbf24; margin-top: 0; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #334155; border-radius: 8px; background: #0f172a; color: white; box-sizing: border-box; font-size: 16px; }
        .btn { background: #2563eb; color: white; border: none; padding: 15px; width: 100%; border-radius: 10px; cursor: pointer; font-weight: bold; font-size: 16px; transition: 0.3s; }
        .btn:hover { background: #3b82f6; }
        .error { background: #ef4444; color: white; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
        .historico-titulo { color: #94a3b8; font-size: 14px; margin-bottom: 10px; display: block; text-transform: uppercase; letter-spacing: 1px; }
        .sala-item { background: #334155; padding: 12px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; text-decoration: none; color: white; margin-bottom: 8px; border-left: 4px solid #fbbf24; transition: 0.2s; }
        .sala-item:hover { background: #475569; transform: translateX(5px); }
        .sala-info { text-align: left; }
        .sala-codigo { font-weight: bold; color: #fbbf24; display: block; }
        .sala-hora { font-size: 11px; color: #94a3b8; }
        .badge { font-size: 10px; background: #059669; padding: 3px 8px; border-radius: 12px; }
    </style>
</head>
<body>

<div class="container">
    <div class="box">
        <h2>Nova Sala 🏠</h2>
        <?php if($erro) echo "<div class='error'>$erro</div>"; ?>
        <form method="POST">
            <input type="text" name="nome" placeholder="Seu Nome (ex: PEDRO)" maxlength="15" required>
            <input type="text" name="codigo_manual" placeholder="Cód. Sala (4 Letras/Números)" maxlength="4" required>
            <button type="submit" class="btn">CRIAR E ENTRAR</button>
        </form>
        <br>
        <a href="index.php" style="color: #94a3b8; text-decoration: none; font-size: 14px;">⬅ Voltar</a>
    </div>

    <?php if($partidas_ativas): ?>
    <div class="box" style="padding: 1.5rem;">
        <span class="historico-titulo">🔄 Continuar Partida</span>
        <?php foreach($partidas_ativas as $p): ?>
            <a href="sala_host.php?id=<?= $p->id ?>" class="sala-item">
                <div class="sala-info">
                    <span class="sala-codigo">SALA: <?= htmlspecialchars($p->codigo_sala, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="sala-hora">Iniciada: <?= date('H:i', strtotime($p->criado_em)) ?></span>
                </div>
                <span class="badge"><?= strtoupper($p->status) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>

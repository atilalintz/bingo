<?php
session_start();

// Ao carregar a página via GET, limpamos vestígios de sessões anteriores 
// para evitar conflitos de salas.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $temp_nome = $_SESSION['usuario_nome'] ?? ''; // Preserva o nome se já digitou no index
    $_SESSION = array(); 
    $_SESSION['usuario_nome'] = $temp_nome;
}

require_once 'config/db.php';

// 1. Busca Cartelas da biblioteca (se as tabelas existirem) para seleção rápida
$personalizadas = [];
$padrao = [];
try {
    $personalizadas = $pdo->query("SELECT id, nick_criador FROM cartelas_biblioteca WHERE nome_cartela != 'Lote Inicial' ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    $padrao = $pdo->query("SELECT id FROM cartelas_biblioteca WHERE nome_cartela = 'Lote Inicial' ORDER BY id ASC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Caso as tabelas de biblioteca não existam ainda, o script não quebra
}

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nick = strtoupper(htmlspecialchars(trim($_POST['nick'])));
    $tipo = $_POST['tipo_jogo'];
    $codigo_sala = strtoupper(trim($_POST['codigo_sala']));
    $cartela_id_biblioteca = $_POST['cartela_id_selecionada'] ?? null;

    // A. Se o usuário montou a própria cartela
    if (!empty($_POST['numeros_final']) && empty($cartela_id_biblioteca)) {
        $numeros_array = json_decode($_POST['numeros_final'], true);
        
        // Ordena os números de cada letra para ficar bonito
        foreach ($numeros_array as $letra => $valores) { 
            sort($numeros_array[$letra], SORT_NUMERIC); 
        }
        $numsJson = json_encode($numeros_array);
    } 
    // B. Se o usuário escolheu uma pronta da biblioteca
    elseif (!empty($cartela_id_biblioteca)) {
        $stmtB = $pdo->prepare("SELECT numeros FROM cartelas_biblioteca WHERE id = ?");
        $stmtB->execute([$cartela_id_biblioteca]);
        $numsJson = $stmtB->fetchColumn();
    }

    if (!empty($numsJson)) {
        if ($tipo === 'digital') {
            // Verifica se a sala existe
            $stmtP = $pdo->prepare("SELECT id FROM partidas WHERE codigo_sala = ? AND status = 'aberta'");
            $stmtP->execute([$codigo_sala]);
            $partida = $stmtP->fetch();

            if ($partida) {
                // Insere o jogador
                $stmtJ = $pdo->prepare("INSERT INTO jogadores (partida_id, nome, is_host) VALUES (?, ?, 0)");
                $stmtJ->execute([$partida->id, $nick]);
                $jogador_id = $pdo->lastInsertId();

                // Insere a cartela vinculada ao jogador
                $stmtC = $pdo->prepare("INSERT INTO cartelas (jogador_id, partida_id, numeros) VALUES (?, ?, ?)");
                $stmtC->execute([$jogador_id, $partida->id, $numsJson]);

                // Configura a Sessão para a sala_jogador.php
                $_SESSION['usuario_id'] = $jogador_id;
                $_SESSION['usuario_nome'] = $nick;
                $_SESSION['partida_id'] = $partida->id;

                header("Location: sala_jogador.php");
                exit;
            } else { 
                $erro = "Sala '$codigo_sala' não encontrada ou já iniciada."; 
            }
        } else {
            // Fluxo para impressão (opcional)
            $_SESSION['tmp_nums'] = $numsJson;
            header("Location: imprimir_cartela.php");
            exit;
        }
    } else {
        $erro = "Selecione ou monte sua cartela primeiro.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo - Montar Cartela</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0f172a; color: white; text-align: center; padding: 20px; margin: 0; }
        .wizard-container { max-width: 500px; margin: 20px auto; background: #1e293b; padding: 25px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); }
        .step { display: none; min-height: 300px; } 
        .step.active { display: flex; flex-direction: column; justify-content: center; }
        .grid-bolas { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin: 20px 0; }
        .bola { width: 45px; height: 45px; line-height: 45px; border-radius: 50%; background: #334155; cursor: pointer; font-weight: bold; border: 2px solid #475569; transition: 0.2s; font-size: 16px; margin: auto; }
        .bola.selected { background: #22c55e; color: black; border-color: #fff; transform: scale(1.1); }
        .btn-nav { padding: 15px 20px; border: none; border-radius: 8px; cursor: pointer; margin: 5px; font-weight: bold; transition: 0.3s; font-size: 14px; }
        .btn-next { background: #2563eb; color: white; }
        .btn-prev { background: #64748b; color: white; }
        .btn-random { background: #f59e0b; color: black; }
        .btn-use { background: #8b5cf6; color: white; width: 100%; margin-top: 10px; }
        .progress-bar { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .dot { width: 30px; height: 30px; background: #334155; border-radius: 50%; line-height: 30px; font-size: 10px; font-weight: bold; color: #94a3b8; }
        .dot.active { background: #2563eb; color: white; box-shadow: 0 0 10px rgba(37, 99, 235, 0.5); }
        input, select { padding: 12px; width: 100%; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: white; font-size: 16px; margin-bottom: 10px; box-sizing: border-box; }
        .erro-msg { background: #ef4444; color: white; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
    </style>
</head>
<body>

<div class="wizard-container">
    <form id="formBingo" method="POST">
        <input type="hidden" name="numeros_final" id="numeros_final">
        <input type="hidden" name="cartela_id_selecionada" id="cartela_id_selecionada">
        
        <div class="progress-bar">
            <?php for($i=0; $i<=6; $i++): ?>
                <div class="dot <?= $i==0?'active':'' ?>" id="dot-<?= $i ?>">
                    <?= $i==0?'ID':($i==6?'OK':['','B','I','N','G','O'][$i]) ?>
                </div>
            <?php endfor; ?>
        </div>

        <div class="step active" id="step-0">
            <h3>Entrar na Partida</h3>
            <?php if($erro): ?> <div class="erro-msg"><?= $erro ?></div> <?php endif; ?>
            
            <input type="text" name="nick" id="input-nick" placeholder="Seu Nome" value="<?= $_SESSION['usuario_nome'] ?? '' ?>" required>
            
            <div style="background: #0f172a; padding: 15px; border-radius: 10px; margin-bottom: 15px; text-align: left; font-size: 14px;">
                <label style="display:block; margin-bottom:10px;">
                    <input type="radio" name="tipo_jogo" value="digital" checked onclick="document.getElementById('div-sala').style.visibility='visible'"> 📱 Jogar no Celular
                </label>
                <div id="div-sala">
                    <input type="text" name="codigo_sala" placeholder="Código da Sala (4 letras)" maxlength="4" style="text-transform: uppercase;">
                </div>
                <hr style="border:0; border-top:1px solid #334155;">
                <label>
                    <input type="radio" name="tipo_jogo" value="papel" onclick="document.getElementById('div-sala').style.visibility='hidden'"> 📄 Só imprimir cartela
                </label>
            </div>

            <button type="button" class="btn-nav btn-next" onclick="validarInicio()">MONTAR MEUS NÚMEROS</button>

            <?php if(!empty($personalizadas) || !empty($padrao)): ?>
            <div style="margin-top: 20px; padding-top: 15px; border-top: 1px dashed #444;">
                <p><small>OU USE UMA PRONTA:</small></p>
                <select id="select-existente" onchange="document.getElementById('cartela_id_selecionada').value = this.value">
                    <option value="">-- Escolha uma --</option>
                    <?php foreach($personalizadas as $p): ?>
                        <option value="<?= $p['id'] ?>">De: <?= htmlspecialchars($p['nick_criador']) ?> (#<?= $p['id'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-nav btn-use">JOGAR COM ESTA</button>
            </div>
            <?php endif; ?>
        </div>

        <?php 
        $letras = ['B','I','N','G','O'];
        $ranges = [[1,15], [16,30], [31,45], [46,60], [61,75]];
        foreach($letras as $index => $letra): 
            $qtd = ($letra == 'N') ? 4 : 5;
        ?>
        <div class="step" id="step-<?= $index + 1 ?>">
            <h3>Coluna <strong style="color:#2563eb"><?= $letra ?></strong></h3>
            <p>Escolha <?= $qtd ?> números de <?= $ranges[$index][0] ?> a <?= $ranges[$index][1] ?>:</p>
            <div class="grid-bolas">
                <?php for($n=$ranges[$index][0]; $n<=$ranges[$index][1]; $n++): ?>
                    <div class="bola" onclick="toggleBola(this, '<?= $letra ?>', <?= $n ?>, <?= $qtd ?>)"><?= $n ?></div>
                <?php endfor; ?>
            </div>
            <div style="display:flex; justify-content: space-between;">
                <button type="button" class="btn-nav btn-prev" onclick="goToStep(<?= $index ?>)">Voltar</button>
                <button type="button" class="btn-nav btn-random" onclick="gerarAleatorio('<?= $letra ?>', <?= $ranges[$index][0] ?>, <?= $ranges[$index][1] ?>, <?= $qtd ?>)">Sorte</button>
                <button type="button" class="btn-nav btn-next" id="next-btn-<?= $letra ?>" onclick="goToStep(<?= $index + 2 ?>)" disabled>Próximo</button>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="step" id="step-6">
            <h3 style="color:#22c55e">🎉 Cartela Pronta!</h3>
            <p>Seus números foram selecionados com sucesso.</p>
            <div style="background:#0f172a; padding:15px; border-radius:10px; margin-bottom:20px;">
                <small>Ao clicar em finalizar, você será levado para a sala de jogo.</small>
            </div>
            <button type="submit" class="btn-nav btn-next" style="background:#22c55e; width:100%; padding:15px; font-size:18px;">ENTRAR NO BINGO</button>
            <button type="button" class="btn-nav btn-prev" onclick="goToStep(5)" style="margin-top:10px;">Corrigir Números</button>
        </div>
    </form>
</div>

<script>
    let selecao = { B: [], I: [], N: [], G: [], O: [] };

    function goToStep(n) {
        document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
        document.getElementById('step-' + n).classList.add('active');
        document.querySelectorAll('.dot').forEach((d, i) => {
            if(i <= n) d.classList.add('active'); else d.classList.remove('active');
        });
    }

    function validarInicio() {
        if (document.getElementById('input-nick').value.trim() === "") return alert("Digite seu nome.");
        goToStep(1);
    }

    function toggleBola(el, letra, num, limite) {
        if (el.classList.contains('selected')) {
            el.classList.remove('selected');
            selecao[letra] = selecao[letra].filter(n => n !== num);
        } else if (selecao[letra].length < limite) {
            el.classList.add('selected');
            selecao[letra].push(num);
        }
        
        document.getElementById('next-btn-' + letra).disabled = (selecao[letra].length < limite);
        document.getElementById('numeros_final').value = JSON.stringify(selecao);
    }

    function gerarAleatorio(letra, min, max, qtd) {
        selecao[letra] = [];
        const container = document.getElementById('step-' + (['B','I','N','G','O'].indexOf(letra)+1));
        container.querySelectorAll('.bola').forEach(b => b.classList.remove('selected'));
        
        let sorteados = [];
        while(sorteados.length < qtd) {
            let r = Math.floor(Math.random() * (max - min + 1)) + min;
            if(!sorteados.includes(r)) sorteados.push(r);
        }
        
        sorteados.forEach(num => {
            container.querySelectorAll('.bola').forEach(b => {
                if(parseInt(b.innerText) === num) {
                    b.classList.add('selected');
                    selecao[letra].push(num);
                }
            });
        });
        document.getElementById('next-btn-' + letra).disabled = false;
        document.getElementById('numeros_final').value = JSON.stringify(selecao);
    }
</script>
</body>
</html>

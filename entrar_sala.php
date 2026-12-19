<?php
session_start();
require_once 'config/db.php';
require_once __DIR__ . '/lib/cartela.php';
require_once __DIR__ . '/lib/pin.php';
require_once __DIR__ . '/lib/salas.php';

// Fecha as salas esquecidas (sem atividade ha 12 horas) antes de montar a lista de salas.
fechar_salas_inativas($pdo);

// Limpa sessões apenas se for um acesso novo via GET sem parâmetros de erro
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['erro'])) {
    $_SESSION = array();
}

$erro = "";

// 1. Busca biblioteca de cartelas para seleção rápida
$personalizadas = [];
try {
    $personalizadas = $pdo->query("SELECT id, nick_criador FROM cartelas_biblioteca WHERE nome_cartela != 'Lote Inicial' ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 2. Busca salas que estão 'abertas' E que ainda NÃO começaram (0 pedras sorteadas)
$salas_disponiveis = [];
try {
    $stmtSalas = $pdo->query("
        SELECT p.id, p.codigo_sala, p.criado_em, 
        (SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id = p.id) as total_sorteadas
        FROM partidas p 
        WHERE p.status = 'aberta' 
        HAVING total_sorteadas = 0
        ORDER BY p.criado_em DESC
    ");
    $salas_disponiveis = $stmtSalas->fetchAll(PDO::FETCH_OBJ);
} catch (Exception $e) {}

// 3. Processamento do Formulário (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nick_bruto = $_POST['nick'] ?? '';
    if (!is_string($nick_bruto)) { $nick_bruto = ''; }
    $nome = mb_strtoupper(mb_substr(trim($nick_bruto), 0, 15, 'UTF-8'), 'UTF-8');
    // Apelido: so letras, numeros, espaco, ponto, hifen e sublinhado (1 a 15 caracteres).
    $nome_invalido = ($nome !== '' && !preg_match('/^[\p{L}\p{N} ._-]{1,15}$/u', $nome));
    $codigo = strtoupper(trim($_POST['codigo_sala']));
    $cartela_id_pronta = $_POST['cartela_id_selecionada'] ?? null;
    $numeros_custom = $_POST['numeros_final'] ?? null;
    $pin = $_POST['pin'] ?? '';

    if ($nome_invalido) {
        $erro = "Apelido inválido: use só letras, números, espaço, ponto, hífen ou sublinhado.";
    } elseif (!empty($nome) && !empty($codigo)) {
        // Verifica se a sala existe, está aberta e se tem 0 bolas sorteadas
        $stmt = $pdo->prepare("
            SELECT id, 
            (SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id = partidas.id) as total_sorteadas 
            FROM partidas WHERE codigo_sala = ? AND status = 'aberta'
        ");
        $stmt->execute([$codigo]);
        $partida = $stmt->fetch(PDO::FETCH_OBJ);

        if ($partida) {
            if ($partida->total_sorteadas > 0) {
                $erro = "Esta sala já iniciou o sorteio. Não é possível entrar.";
            } else {
                $numsJson = null;

                // Define qual cartela usar
                if (!empty($cartela_id_pronta)) {
                    $stmtB = $pdo->prepare("SELECT dados_json FROM cartelas_biblioteca WHERE id = ?");
                    $stmtB->execute([$cartela_id_pronta]);
                    $numsJson = $stmtB->fetchColumn(); 
                } elseif (!empty($numeros_custom)) {
                    $numsJson = $numeros_custom; 
                }

                // Valida a cartela no servidor (lib/cartela.php): devolve a cartela limpa e
                // ordenada, ou null se nao for uma cartela de bingo valida.
                $cartela_invalida = false;
                if ($numsJson) {
                    $numsJson = validar_cartela($numsJson);
                    if ($numsJson === null) {
                        $cartela_invalida = true;
                    }
                }

                $pin_invalido = !pin_formato_valido($pin);

                if ($numsJson && !$pin_invalido) {

                    try {
                        $pdo->beginTransaction();

                        // Verifica se já existe um jogador com este nome NESTA partida
                        $stmtCheck = $pdo->prepare("SELECT id, pin_hash, pin_tentativas, (pin_bloqueado_ate IS NOT NULL AND pin_bloqueado_ate > NOW()) AS bloqueado FROM jogadores WHERE partida_id = ? AND nome = ? FOR UPDATE");
                        $stmtCheck->execute([$partida->id, $nome]);
                        $jogador_existente = $stmtCheck->fetch(PDO::FETCH_OBJ);

                        if ($jogador_existente) {
                            // Apelido ja existe: so reaproveita se o PIN conferir (anti-sequestro de apelido).
                            $resultado_pin = pin_conferir($pdo, $jogador_existente, $pin);
                            if ($resultado_pin !== 'ok') {
                                $pdo->commit(); // grava o contador de tentativas
                                throw new PinRecusadoException($resultado_pin === 'bloqueado'
                                    ? "Muitas tentativas erradas para este apelido. Tente de novo em alguns minutos ou escolha outro apelido."
                                    : "Este apelido já está em uso nesta sala e o PIN não confere. Escolha outro apelido.");
                            }
                            $jogador_id = $jogador_existente->id;
                            $stmtUC = $pdo->prepare("UPDATE cartelas SET numeros = ? WHERE jogador_id = ? AND partida_id = ?");
                            $stmtUC->execute([$numsJson, $jogador_id, $partida->id]);
                        } else {
                            $stmtJ = $pdo->prepare("INSERT INTO jogadores (partida_id, nome, is_host, pin_hash) VALUES (?, ?, 0, ?)");
                            $stmtJ->execute([$partida->id, $nome, pin_gerar_hash($pin)]);
                            $jogador_id = $pdo->lastInsertId();

                            $stmtC = $pdo->prepare("INSERT INTO cartelas (jogador_id, partida_id, numeros) VALUES (?, ?, ?)");
                            $stmtC->execute([$jogador_id, $partida->id, $numsJson]);
                        }

                        $pdo->commit();

                        $_SESSION['usuario_id'] = $jogador_id;
                        $_SESSION['usuario_nome'] = $nome;
                        $_SESSION['partida_id'] = $partida->id;

                        header("Location: sala_jogador.php");
                        exit;

                    } catch (PinRecusadoException $e) {
                        // PIN errado ou apelido bloqueado: so mostra o aviso.
                        $erro = $e->getMessage();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $erro = "Erro ao entrar na sala.";
                    }
                } else {
                    $erro = $pin_invalido ? "Informe um PIN de 4 números." : ($cartela_invalida ? "Cartela inválida. Monte outra ou escolha da lista." : "Selecione uma cartela ou monte a sua.");
                }
            }
        } else {
            $erro = "Sala não encontrada ou já finalizada.";
        }
    } else {
        $erro = "Preencha seu nome e o código da sala.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo - Entrar</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: white; text-align: center; padding: 20px; margin: 0; }
        .wizard-container { max-width: 450px; margin: 20px auto; }
        .box { background: #1e293b; padding: 25px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); border: 1px solid #334155; margin-bottom: 20px; }
        .step { display: none; } .step.active { display: block; }
        .grid-bolas { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin: 15px 0; }
        .bola { width: 40px; height: 40px; line-height: 40px; border-radius: 50%; background: #0f172a; cursor: pointer; font-weight: bold; border: 2px solid #334155; font-size: 14px; margin: auto; transition: 0.2s; color: #94a3b8; }
        .bola:hover { border-color: #2563eb; color: #fff; }
        .bola.selected { background: #22c55e; color: black; border-color: #fff; transform: scale(1.1); }
        
        .btn-nav { padding: 12px; border: none; border-radius: 10px; cursor: pointer; margin: 5px; font-weight: bold; transition: 0.3s; }
        .btn-next { background: #2563eb; color: white; width: 100%; }
        .btn-prev { background: #64748b; color: white; flex: 1; }
        .btn-random { background: #f59e0b; color: black; flex: 1; }
        .btn-nav:disabled { opacity: 0.3; cursor: not-allowed; }
        
        input, select { padding: 12px; width: 100%; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: white; font-size: 16px; margin-bottom: 10px; box-sizing: border-box; text-align: center; }
        .erro-msg { background: #ef4444; color: white; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
        
        /* Lista de Salas */
        .titulo-lista { color: #94a3b8; font-size: 12px; margin-bottom: 10px; display: block; text-transform: uppercase; }
        .sala-link { background: #334155; padding: 12px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; text-decoration: none; color: white; margin-bottom: 8px; border-left: 4px solid #22c55e; transition: 0.2s; }
        .sala-link:hover { background: #475569; transform: translateX(5px); }
        .sala-codigo { font-weight: bold; color: #22c55e; }
    </style>
</head>
<body>

<div class="wizard-container">
    <form id="formBingo" method="POST">
        <input type="hidden" name="numeros_final" id="numeros_final">
        <input type="hidden" name="cartela_id_selecionada" id="cartela_id_selecionada">

        <div class="step active" id="step-0">
            <div class="box">
                <h2>BINGO 🎮</h2>
                <?php if($erro): ?> <div class="erro-msg"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div> <?php endif; ?>
                
                <input type="text" name="nick" id="input-nick" placeholder="Seu Apelido" maxlength="15" required>
                <input type="text" name="codigo_sala" id="input-sala" placeholder="Código da Sala" maxlength="4" style="text-transform: uppercase;" required>
                <input type="password" name="pin" id="input-pin" placeholder="PIN (4 números)" maxlength="4" inputmode="numeric" pattern="[0-9]{4}" autocomplete="off" required>
                <small style="color:#94a3b8; display:block; margin-bottom:10px;">Crie 4 números só para este jogo. Não use o PIN do seu banco ou do celular. Você vai precisar dele para voltar com este apelido.</small>
                
                <button type="button" class="btn-nav btn-next" onclick="validarBasico()">MONTAR MINHA CARTELA</button>

                <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #334155;">
                    <p><small style="color:#94a3b8">OU USE UMA PRONTA:</small></p>
                    <select id="select-existente" onchange="document.getElementById('cartela_id_selecionada').value = this.value">
                        <option value="">-- Biblioteca de Cartelas --</option>
                        <?php foreach($personalizadas as $p): ?>
                            <option value="<?= $p['id'] ?>">👤 <?= htmlspecialchars($p['nick_criador']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-nav btn-next" style="background:#8b5cf6;">ENTRAR COM ESTA</button>
                </div>
            </div>

            <?php if($salas_disponiveis): ?>
            <div class="box" style="padding: 1.2rem;">
                <span class="titulo-lista">📍 Salas disponíveis agora:</span>
                <?php foreach($salas_disponiveis as $s): ?>
                    <a href="javascript:void(0)" onclick="preencherSala(<?= htmlspecialchars(json_encode($s->codigo_sala), ENT_QUOTES, 'UTF-8') ?>)" class="sala-link">
                        <span class="sala-codigo">SALA: <?= htmlspecialchars($s->codigo_sala, ENT_QUOTES, 'UTF-8') ?></span>
                        <small style="color:#94a3b8"><?= date('H:i', strtotime($s->criado_em)) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <a href="index.php" style="color: #94a3b8; text-decoration: none; font-size: 13px;">⬅ Voltar ao Início</a>
        </div>

        <?php 
        $letras = ['B','I','N','G','O'];
        $ranges = [[1,15], [16,30], [31,45], [46,60], [61,75]];
        foreach($letras as $index => $letra): 
            $qtd = ($letra == 'N') ? 4 : 5;
        ?>
        <div class="step" id="step-<?= $index + 1 ?>">
            <div class="box">
                <h2 style="color:#fbbf24; margin:0">Coluna <?= $letra ?></h2>
                <p><small>Selecione <?= $qtd ?> números</small></p>
                <div class="grid-bolas">
                    <?php for($n=$ranges[$index][0]; $n<=$ranges[$index][1]; $n++): ?>
                        <div class="bola bola-<?= $letra ?>" onclick="toggleBola(this, '<?= $letra ?>', <?= $n ?>, <?= $qtd ?>)"><?= $n ?></div>
                    <?php endfor; ?>
                </div>
                <div style="display:flex; gap:5px;">
                    <button type="button" class="btn-nav btn-prev" onclick="goToStep(<?= $index ?>)">Voltar</button>
                    <button type="button" class="btn-nav btn-random" onclick="gerarAleatorio('<?= $letra ?>', <?= $ranges[$index][0] ?>, <?= $ranges[$index][1] ?>, <?= $qtd ?>)">Sorte</button>
                    <button type="button" class="btn-nav btn-next" id="next-btn-<?= $letra ?>" onclick="goToStep(<?= $index + 2 ?>)" disabled style="flex:1">Próximo</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="step" id="step-6">
            <div class="box">
                <h2 style="color:#22c55e">🎉 Cartela Pronta!</h2>
                <p>Tudo pronto para começar o jogo.</p>
                
                <button type="button" id="btn-salvar-lib" class="btn-nav" style="background:#f59e0b; color:black; margin-bottom:15px; width:100%;" onclick="salvarNaBiblioteca()">
                    💾 SALVAR NA MINHA BIBLIOTECA
                </button>

                <button type="submit" class="btn-nav btn-next" style="background:#22c55e; padding:18px; font-size:18px;">
                    ENTRAR NO JOGO AGORA
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    let selecao = { B: [], I: [], N: [], G: [], O: [] };

    function preencherSala(cod) {
        document.getElementById('input-sala').value = cod;
        document.getElementById('input-nick').focus();
    }

    function goToStep(n) {
        document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
        document.getElementById('step-' + n).classList.add('active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validarBasico() {
        const nome = document.getElementById('input-nick').value.trim();
        const sala = document.getElementById('input-sala').value.trim();
        if (nome === "" || sala === "") return alert("Preencha seu apelido e a sala!");
        const pin = document.getElementById('input-pin').value;
        if (!/^[0-9]{4}$/.test(pin)) return alert("O PIN precisa ter exatamente 4 números.");
        document.getElementById('cartela_id_selecionada').value = ""; 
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
        container.querySelectorAll('.bola-' + letra).forEach(b => b.classList.remove('selected'));
        
        let sorteados = [];
        while(sorteados.length < qtd) {
            let r = Math.floor(Math.random() * (max - min + 1)) + min;
            if(!sorteados.includes(r)) sorteados.push(r);
        }

        container.querySelectorAll('.bola-' + letra).forEach(b => {
            if(sorteados.includes(parseInt(b.innerText))) {
                b.classList.add('selected');
                selecao[letra].push(parseInt(b.innerText));
            }
        });

        document.getElementById('next-btn-' + letra).disabled = false;
        document.getElementById('numeros_final').value = JSON.stringify(selecao);
    }
    
    function salvarNaBiblioteca() {
        const btn = document.getElementById('btn-salvar-lib');
        const nick = document.getElementById('input-nick').value;
        const numeros = document.getElementById('numeros_final').value;

        if (!numeros) return alert("Monte a cartela primeiro!");

        btn.disabled = true;
        btn.innerText = "⏳ SALVANDO...";

        const formData = new FormData();
        formData.append('nick', nick);
        formData.append('numeros', numeros);

        fetch('ajax_salvar_biblioteca.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.sucesso) {
                btn.style.background = "#22c55e";
                btn.style.color = "white";
                btn.innerText = "✅ SALVA COM SUCESSO!";
            } else {
                alert("Erro ao salvar: " + data.erro);
                btn.disabled = false;
                btn.innerText = "💾 TENTAR NOVAMENTE";
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            btn.disabled = false;
        });
    }
</script>
</body>
</html>

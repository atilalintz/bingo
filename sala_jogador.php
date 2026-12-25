<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['usuario_nome'])) { header("Location: index.php"); exit; }

$jogador_id = $_SESSION['usuario_id'];
$partida_id = $_SESSION['partida_id'];
$meu_nome = $_SESSION['usuario_nome'];

// 1. Busca os números e o ID da cartela
$stmt = $pdo->prepare("SELECT id, numeros FROM cartelas WHERE jogador_id = ? AND partida_id = ?");
$stmt->execute([$jogador_id, $partida_id]);
$cartela_data = $stmt->fetch(PDO::FETCH_OBJ);

if (!$cartela_data) { header("Location: entrar_sala.php"); exit; }
$minha_cartela = json_decode($cartela_data->numeros, true);

// Formata o ID da cartela (Ex: 042MARCOS)
$exibir_id_cartela = str_pad($cartela_data->id, 3, "0", STR_PAD_LEFT) . $meu_nome;

$stmt = $pdo->prepare("SELECT codigo_sala FROM partidas WHERE id = ?");
$stmt->execute([$partida_id]);
$partida = $stmt->fetch(PDO::FETCH_OBJ);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo - <?php echo htmlspecialchars($exibir_id_cartela, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: white; text-align: center; margin: 0; padding: 10px; }
        .flex-container { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; }
        
        .cartela-box { background: #1e293b; padding: 10px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); width: 95%; max-width: 350px; }
        .id-cartela-topo { background: #334155; color: #fbbf24; font-size: 12px; padding: 8px; border-radius: 8px 8px 0 0; font-weight: bold; margin-bottom: 5px; }
        table { border-collapse: collapse; margin: auto; width: 100%; table-layout: fixed; background: #0f172a; border-radius: 8px; overflow: hidden; }
        th { background: #2563eb; color: white; height: 35px; border: 1px solid #334155; }
        
        td { border: 1px solid #334155; height: 55px; font-weight: bold; font-size: 20px; color: #94a3b8; cursor: pointer; user-select: none; position: relative; }
        td:active { background: #334155; }
        
        .marcado { background: #22c55e; color: white; border-radius: 50%; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; margin: auto; box-shadow: 0 0 10px rgba(34, 197, 94, 0.5); pointer-events: none; animation: pop 0.3s ease; }
        @keyframes pop { 0% { transform: scale(0.5); } 100% { transform: scale(1); } }
        .centro-sala { font-size: 11px; color: #60a5fa; line-height: 1.1; font-weight: normal; }

        .btn-conferir { background: #8b5cf6; color: white; border: none; padding: 12px; border-radius: 10px; font-weight: bold; width: 100%; margin-bottom: 10px; cursor: pointer; text-transform: uppercase; }

        .faixa-bingo { background:#16a34a; color:white; padding:16px; border-radius:15px; margin-top:10px; text-align:center; border:3px solid white; }
        .faixa-bingo.faixa-eu { background:#f59e0b; color:black; }
        .faixa-titulo { font-size:22px; font-weight:800; margin-bottom:4px; }
        #painel-voto { display:none; background:#f59e0b; color: black; padding:20px; border-radius:15px; margin-top:10px; width:95%; max-width:350px; border: 3px solid white; }
        #voto-botoes { display: none; justify-content: center; gap: 10px; margin-top: 15px; }
        .btn-voto { padding: 12px 10px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; color: white; flex: 1; }
        
        #telao-bola { font-size: 90px; color: #fbbf24; font-weight: bold; height: 110px; display: flex; align-items: center; justify-content: center; width: 100%; text-shadow: 0 0 20px rgba(251, 191, 36, 0.3); }
        #painel-sorteio { background: #1e293b; padding: 15px; border-radius: 15px; width: 95%; max-width: 350px; margin-top: 15px; border: 1px solid #334155; }
        #lista-bolas { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin-top: 10px; }
        .bola-saiu { background: #2563eb; color: #fff; width: 32px; height: 32px; line-height: 32px; border-radius: 50%; font-size: 13px; font-weight: bold; border: 1px solid white; }
        .bola-recente { background: #f59e0b; transform: scale(1.1); }
        .btn-sair { display: block; background: #ef4444; color: white; text-decoration: none; padding: 15px; border-radius: 10px; font-weight: bold; margin-top: 10px; }
        
        /* Estilo para a pedra individual do desempate */
        .alerta-pedra-pessoal {
            background: #1e40af;
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin: 15px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            border: 2px solid #3b82f6;
            animation: slideIn 0.4s ease-out;
        }
        .alerta-pedra-pessoal small { display: block; text-transform: uppercase; font-size: 11px; letter-spacing: 1px; margin-bottom: 8px; opacity: 0.9; }
        .alerta-pedra-pessoal .numero-grande { font-size: 64px; font-weight: 900; line-height: 1; margin: 5px 0; color: #fbbf24; }
        @keyframes slideIn { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    </style>
</head>
<body>

    <div id="status-jogo" style="margin-bottom:15px; font-size: 16px; font-weight:bold; color:#94a3b8; background: rgba(0,0,0,0.2); padding: 5px;">Aguardando...</div>

    <div class="flex-container">
        <div id="exibicao-premio" style="background: #22c55e; color: white; padding: 12px; border-radius: 12px; width: 95%; max-width: 350px; margin-bottom: 10px; font-weight: bold; display: none; border: 2px solid white;">
            🎁 PRÊMIO: <span id="valor-premio">--</span>
        </div>

        <div id="area-alerta-vitoria" style="width: 95%; max-width: 350px;"></div>
    <div id="ultimo-premio" style="display:none; width:95%; max-width:350px; margin-top:8px; padding:8px 12px; border-radius:10px; background:#1e293b; color:#fbbf24; font-size:13px; text-align:center;"></div>

        <div id="painel-voto">
            <h3 id="voto-titulo" style="margin:0;">🏆 BINGO!</h3>
            <div id="voto-botoes">
                <button onclick="votar('dividir')" class="btn-voto" style="background:#059669">🤝 DIVIDIR</button>
                <button onclick="votar('sorteio')" class="btn-voto" style="background:#1d4ed8">🎲 PEDRA MAIOR</button>
            </div>
        </div>

        <div class="cartela-box">
            <button onclick="conferirAutomatico()" class="btn-conferir">🔍 Marcar Tudo</button>
            <div class="id-cartela-topo">🛒 CARTELA: <?php echo htmlspecialchars($exibir_id_cartela, ENT_QUOTES, 'UTF-8'); ?></div>
            <table>
                <thead><tr><th>B</th><th>I</th><th>N</th><th>G</th><th>O</th></tr></thead>
                <tbody>
                <?php for($i=0; $i<5; $i++): ?>
                <tr>
                <?php foreach(['B','I','N','G','O'] as $letra): 
                    $isCentro = ($letra == 'N' && $i == 2);
                    $idx = ($letra == 'N' && $i > 2) ? $i - 1 : $i;
                    $val = $isCentro ? "SALA" : ($minha_cartela[$letra][$idx] ?? '');
                ?>
                <td class="cell-bingo cell-num-<?php echo $val; ?>" 
                    data-valor="<?php echo $val; ?>" 
                    onclick="marcarManual(this)">
                    <?php if($isCentro): ?>
                        <div class="centro-sala">SALA<br><strong><?php echo htmlspecialchars($partida->codigo_sala, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    <?php else: echo $val; endif; ?>
                </td>
                <?php endforeach; ?>
                </tr>
                <?php endfor; ?>
                </tbody>
            </table>
        </div>

        <div id="telao-bola">--</div>
        
        <div id="painel-sorteio">
            <strong>Histórico (Últimas 15)</strong>
            <div id="lista-bolas"></div>
        </div>

        <div style="width: 100%; max-width: 350px;">
            <a href="index.php" onclick="return confirm('Sair do jogo?')" class="btn-sair">❌ SAIR DA SALA</a>
        </div>
    </div>

<script>
function getNumeroFormatado(numero) {
    if (!numero || numero == 0) return "--";
    const num = parseInt(numero);
    const letras = ['B', 'I', 'N', 'G', 'O'];
    const indice = Math.ceil(num / 15) - 1;
    const letra = letras[indice] || '';
    return letra + "-" + num;
}

let ultimoStatus = null;
let bolasSorteadasGlobal = [];
let jaVotou = false;
let ultimaBolaExibida = null;
let processandoAtualizacao = false;
// Escapa texto vindo do servidor antes de coloca-lo em innerHTML (evita XSS).
function esc(t) {
    return String(t).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

const MEU_NOME = <?php echo json_encode($meu_nome, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '""'; ?>;

// --- NOVA FUNÇÃO PARA LIMPAR AS MARCAÇÕES ---
function limparCartelaVisual() {
    document.querySelectorAll('.cell-bingo').forEach(cell => {
        const val = cell.getAttribute('data-valor');
        // Se não for o centro (SALA), remove a div 'marcado' e volta o número original
        if (val !== "SALA" && val !== null) {
            cell.innerHTML = val; 
        }
    });
}

function marcarManual(el) {
    const valor = el.getAttribute('data-valor');
    if (valor === "SALA" || !valor) return;
    const numInt = parseInt(valor);
    const jaMarcado = el.querySelector('.marcado');
    
    if (!jaMarcado && bolasSorteadasGlobal.includes(numInt)) {
        el.innerHTML = `<div class="marcado">${valor}</div>`;
    } else if (jaMarcado) {
        el.innerHTML = valor; 
    }
}

function conferirAutomatico() {
    if (bolasSorteadasGlobal.length === 0) return;
    document.querySelectorAll('.cell-bingo').forEach(cell => {
        const val = cell.getAttribute('data-valor');
        if (val === "SALA" || !val) return;
        const numInt = parseInt(val);
        if (bolasSorteadasGlobal.includes(numInt)) {
            if (!cell.querySelector('.marcado')) {
                cell.innerHTML = `<div class="marcado">${val}</div>`;
            }
        }
    });
}

function votar(opcao) {
    if(jaVotou) return;
    jaVotou = true;
    document.getElementById('voto-botoes').innerHTML = "<p style='color:black;'>Enviando voto...</p>";
    
    fetch('ajax_votar.php?tipo=' + opcao)
        .then(r => r.json())
        .then(data => {
            if (data && data.erro && data.erro.indexOf('votou') === -1) {
                // O servidor recusou o voto: avisa o motivo.
                alert(data.erro);
                document.getElementById('voto-botoes').innerHTML = "<p style='color:black;'>Não foi possível registrar o voto.</p>";
                return;
            }
            document.getElementById('voto-botoes').innerHTML = "<p style='color:black; font-weight:bold;'>✅ Voto registrado!</p>";
        })
        .catch(() => { jaVotou = false; });
}

function atualizar() {
    if (processandoAtualizacao) return;
    processandoAtualizacao = true;

    fetch('ajax_ping.php').catch(() => {}); 

    fetch('ajax_status.php')
    .then(r => r.json())
    .then(data => {
        processandoAtualizacao = false;
        if (data.erro) return;

        // 1. PRÊMIO
        const painelPremio = document.getElementById('exibicao-premio');
        const valorPremio = document.getElementById('valor-premio');
        if (data.premio_atual) {
            painelPremio.style.display = 'block';
            valorPremio.innerText = data.premio_atual;
        } else {
            painelPremio.style.display = 'none';
        }

        // 2. STATUS
        if (data.status_texto !== ultimoStatus) {
            document.getElementById('status-jogo').innerText = data.status_texto;
            ultimoStatus = data.status_texto;
        }

        // 3. TELÃO E HISTÓRICO
        const novasBolas = data.sorteados ? data.sorteados.map(Number) : [];
        const listaEl = document.getElementById('lista-bolas');
        const telaoEl = document.getElementById('telao-bola');

        // VERIFICAÇÃO DE RESET (Quando as bolas somem do servidor)
        if (novasBolas.length === 0) {
            if (bolasSorteadasGlobal.length > 0) {
                limparCartelaVisual(); // Limpa as marcações verdes
            }
            bolasSorteadasGlobal = [];
            listaEl.innerHTML = ''; 
            telaoEl.innerText = '--';
            ultimaBolaExibida = null;
        } else {
            const ultimaBolaReal = novasBolas[novasBolas.length - 1];
            if (ultimaBolaReal !== ultimaBolaExibida) {
                telaoEl.innerText = getNumeroFormatado(ultimaBolaReal);
                ultimaBolaExibida = ultimaBolaReal;
                bolasSorteadasGlobal = novasBolas;
                
                let ultimasQuinze = novasBolas.slice(-15).reverse();
                let htmlBolas = "";
                ultimasQuinze.forEach((num, idx) => {
                    const classeExtra = (idx === 0) ? 'bola-saiu bola-recente' : 'bola-saiu';
                    htmlBolas += `<div class="${classeExtra}">${getNumeroFormatado(num)}</div>`;
                });
                listaEl.innerHTML = htmlBolas;
            }
        }

        // 4. LÓGICA DE VOTANTES E DESEMPATE
        atualizarUltimoPremio(data);
        const painelVoto = document.getElementById('painel-voto');
        const tituloVoto = document.getElementById('voto-titulo');
        const botoesVoto = document.getElementById('voto-botoes');
        const areaAlerta = document.getElementById('area-alerta-vitoria');

        if (data.status === 'aberta') {
            painelVoto.style.display = 'none';
            areaAlerta.innerHTML = '';
            ultimaFaixa = '';
            
            // --- RESET DE VOTAÇÃO ---
            jaVotou = false; 
            // Restaura os botões originais para a próxima vez que houver empate
            botoesVoto.innerHTML = `
                <button onclick="votar('dividir')" class="btn-voto" style="background:#059669">🤝 DIVIDIR</button>
                <button onclick="votar('sorteio')" class="btn-voto" style="background:#1d4ed8">🎲 PEDRA MAIOR</button>
            `;
            return;
        }

        if (data.status === 'desempate') {
            if (areaAlerta.innerHTML === '') {
                fetch('ajax_minha_pedra.php')
                .then(r => r.json())
                .then(res => {
                    if (res.pedra) {
                        areaAlerta.innerHTML = `
                            <div class="alerta-pedra-pessoal">
                                <small>SUA PEDRA NO DESEMPATE</small>
                                <div class="numero-grande">${res.pedra}</div>
                                <p style="font-size:11px; margin-top:5px; opacity:0.8;">Aguardando o Host decidir o vencedor...</p>
                            </div>`;
                    }
                });
            }
            painelVoto.style.display = 'none';
        }

        if (data.vencedores && data.vencedores.length > 0) {
            if (data.status === 'bingo' && data.vencedores.length === 1) {
                // Um unico vencedor: so avisa (nao ha votacao).
                painelVoto.style.display = 'none';
                const euVenci = data.vencedores.includes(MEU_NOME);
                const premioTxt = data.premio_atual ? esc(data.premio_atual) : '—';
                const faixa = euVenci
                    ? `<div class="faixa-bingo faixa-eu"><div class="faixa-titulo">🎉 VOCÊ FEZ BINGO!</div><small>Aguardando o host confirmar o prêmio: ${premioTxt}</small></div>`
                    : `<div class="faixa-bingo"><div class="faixa-titulo">🏆 BINGO!</div><div>${esc(data.vencedores[0])}</div><small>Aguardando o host confirmar o prêmio: ${premioTxt}</small></div>`;
                if (ultimaFaixa !== faixa) {
                    areaAlerta.innerHTML = faixa;
                    ultimaFaixa = faixa;
                }
            } else if (data.status === 'bingo') {
                painelVoto.style.display = 'block';
                let nomes = data.vencedores.join(', ');
                tituloVoto.innerHTML = `🏆 EMPATE!<br><small>${esc(nomes)}</small>`;
                
                if (data.vencedores.includes(MEU_NOME)) {
                    botoesVoto.style.display = 'flex';
                } else {
                    botoesVoto.style.display = 'none';
                    tituloVoto.innerHTML += `<br><small>Aguardando decisão dos vencedores...</small>`;
                }
            }
        }
    })
    .catch(() => { processandoAtualizacao = false; });
}

let ultimaFaixa = '';

// Mostra o resultado da ultima rodada (depois que o host resolve o bingo).
function atualizarUltimoPremio(data) {
    const el = document.getElementById('ultimo-premio');
    if (!el) return;
    const temBolas = data.sorteados && data.sorteados.length > 0;
    if (data.ultimo_premio && temBolas && data.status === 'aberta') {
        el.textContent = '🏅 Último prêmio: ' + data.ultimo_premio.nome + ' — ' + (data.ultimo_premio.ganhadores || '');
        el.style.display = 'block';
    } else {
        el.textContent = '';
        el.style.display = 'none';
    }
}

setInterval(atualizar, 1000);
atualizar();
</script>
</body>
</html>

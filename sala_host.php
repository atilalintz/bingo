<?php
require_once 'config/db.php';
session_start();

// 🔒 1. Validação de Login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

// 📌 2. Captura o ID da partida
if (isset($_GET['id'])) {
    $_SESSION['partida_id'] = (int)$_GET['id'];
}

if (!isset($_SESSION['partida_id'])) {
    header("Location: index.php");
    exit;
}

$partida_id = (int)$_SESSION['partida_id'];
$usuario_id = (int)$_SESSION['usuario_id'];

// 🔎 3. Busca a partida no banco
$stmt = $pdo->prepare("SELECT * FROM partidas WHERE id = ?");
$stmt->execute([$partida_id]);
$partida = $stmt->fetch(PDO::FETCH_OBJ);

// 🔒 4. Validação de Segurança
if (!$partida || (int)$partida->host_id !== $usuario_id) {
    unset($_SESSION['is_host']);
    header("Location: index.php");
    exit;
}

$_SESSION['is_host'] = true;

// Busca bolas já sorteadas
$stmtS = $pdo->prepare("SELECT numero FROM numeros_sorteados WHERE partida_id = ? ORDER BY id DESC");
$stmtS->execute([$partida_id]);
$sorteados = $stmtS->fetchAll(PDO::FETCH_COLUMN);

$ultima_bola = !empty($sorteados) ? $sorteados[0] : '--';

function formatarBolaServidor($num) {
    if (!$num || $num == '--') return '--';
    $letras = ['B', 'I', 'N', 'G', 'O'];
    $indice = ceil($num / 15) - 1;
    return ($letras[$indice] ?? '') . "-" . $num;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Host - Bingo Profissional</title>
    <style>
        :root { --bg: #0f172a; --card: #1e293b; --accent: #fbbf24; --blue: #2563eb; --green: #22c55e; --red: #ef4444; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: white; text-align: center; margin: 0; padding: 10px; overflow-x: hidden; }
        .container { max-width: 900px; margin: auto; }
        
        .info-topo { background: var(--card); padding: 20px; border-radius: 15px; margin-bottom: 20px; border: 1px solid #334155; }
        .numero-grande { font-size: 100px; color: var(--accent); font-weight: bold; min-height: 140px; display: flex; align-items: center; justify-content: center; text-shadow: 0 4px 10px rgba(0,0,0,0.5); }
        
        .animar-bola { animation: bounce 0.5s ease-in-out; }
        @keyframes bounce { 0% { transform: scale(0.8); } 50% { transform: scale(1.1); } 100% { transform: scale(1); } }

        .grid-bingo { display: grid; grid-template-columns: repeat(15, 1fr); gap: 5px; background: var(--card); padding: 15px; border-radius: 12px; }
        .bola { width: 100%; aspect-ratio: 1/1; display: flex; align-items: center; justify-content: center; background: var(--bg); border-radius: 50%; font-size: 14px; opacity: 0.3; border: 1px solid #334155; transition: 0.3s; }
        .bola.sorteada { background: var(--blue); opacity: 1; font-weight: bold; box-shadow: 0 0 15px var(--blue); transform: scale(1.1); border: 2px solid white; color: white; }
        
        .controles { margin-top: 25px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { padding: 15px; border: none; border-radius: 10px; font-weight: bold; cursor: pointer; text-transform: uppercase; min-width: 120px; text-decoration: none; color: white; transition: 0.2s; }
        .btn:active { transform: scale(0.95); }
        .btn-proximo { background: var(--green); flex: 2; font-size: 1.2em; }
        .btn-auto { background: var(--accent); color: var(--bg); }
        .btn-reset { background: #475569; }

        /* Modal estilizado para não travar a UI */
        #modal-vitoria { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.9); z-index:9999; align-items:center; justify-content:center; padding: 15px; }
        .modal-box { background:var(--card); width:100%; max-width:500px; padding:30px; border:4px solid var(--accent); border-radius:20px; box-shadow: 0 0 50px rgba(0,0,0,1); }

        .secao-premios { background: var(--card); padding: 20px; border-radius: 15px; margin-top: 20px; text-align: left; }
        .item-premio { background: var(--bg); padding: 12px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-left: 4px solid #475569; }
        .item-premio.ativo { border-left-color: var(--accent); background: rgba(251, 191, 36, 0.05); }

        @media (max-width: 600px) { .grid-bingo { grid-template-columns: repeat(5, 1fr); } }
    </style>
</head>
<body>

<div class="container">
    <div id="modal-vitoria">
        <div class="modal-box">
            <h1 style="color:var(--accent); font-size:2.5em; margin:0;">BINGO! 🏆</h1>
            <p style="margin:10px 0;">Vencedores:</p>
            <div id="nomes-vencedores-modal" style="font-size:1.5em; font-weight:bold; background:#0f172a; padding:15px; border-radius:12px; color:var(--green); margin-bottom:15px; min-height: 40px;"></div>

            <div style="background:rgba(255,255,255,0.05); padding:15px; border-radius:10px; margin-bottom:15px; text-align: left;">
                <h4 style="margin:0 0 10px 0; font-size:0.9em; color:#94a3b8; text-transform: uppercase;">Ações e Pedras:</h4>
                <div id="lista-votos-detalhe" style="max-height: 200px; overflow-y: auto;"></div>
            </div>

            <div style="display:flex; gap:10px; flex-direction:column;">
                <button onclick="window.location.href='resolver_vitoria.php'" style="width:100%; padding:15px; background:var(--accent); color: #000; border:none; border-radius:10px; font-weight:bold; cursor:pointer;">
                    RESOLVER PREMIAÇÃO
                </button>
                <button onclick="fecharModalVitoria()" style="background:transparent; color:#94a3b8; border:none; cursor:pointer; font-size:0.9em; padding: 10px;">Fechar visualização</button>
            </div>
        </div>
    </div>

    <div class="info-topo">
        <h1>SALA: <span style="color: var(--accent);"><?= htmlspecialchars($partida->codigo_sala, ENT_QUOTES, 'UTF-8') ?></span></h1>
        <div id="nomes-jogadores">Buscando jogadores...</div>
        <div class="numero-grande" id="bola-atual"><?= formatarBolaServidor($ultima_bola) ?></div>
    </div>

    <div style="margin-bottom: 20px; background: var(--card); padding: 15px; border-radius: 12px; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
        <div>
            <label>🎯 Modo:</label>
            <select id="modo_vitoria" onchange="mudarModo(this.value)" style="background: var(--bg); color: white; padding: 8px; border-radius: 8px; border:1px solid #334155;">
                <?php foreach(['cheia'=>'Cartela Cheia', 'linha'=>'Linha', 'coluna'=>'Coluna', 'diagonal'=>'Diagonal'] as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $partida->modo_vitoria == $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>⏱ Intervalo:</label>
            <select id="intervalo" style="background: var(--bg); color: white; padding: 8px; border-radius: 8px; border:1px solid #334155;">
                <option value="3000">3 Segundos</option>
                <option value="5000" selected>5 Segundos</option>
                <option value="8000">8 Segundos</option>
            </select>
        </div>
    </div>

    <div class="grid-bingo">
        <?php for($i=1; $i<=75; $i++): ?>
            <div id="bola-<?= $i ?>" class="bola <?= in_array($i, $sorteados) ? 'sorteada' : '' ?>"><?= $i ?></div>
        <?php endfor; ?>
    </div>

    <div class="controles">
        <button onclick="sortearProxima()" id="btn-proximo" class="btn btn-proximo">SORTEAR BOLA</button>
        <button onclick="alternarAutomatico()" id="btn-auto" class="btn btn-auto">MODO AUTOMÁTICO</button>
        <a href="reset_partida.php" class="btn btn-reset" onclick="return confirm('Deseja reiniciar as bolas desta rodada?')">RECOMEÇAR</a>
        <a href="finalizar_sala.php" class="btn" style="background:var(--red);" onclick="return confirm('Fechar sala permanentemente?')">FECHAR SALA</a>
    </div>

    <div class="secao-premios">
        <h3 style="color:var(--accent); margin-top:0;">🎁 Prêmios</h3>
        <div style="display: flex; gap: 10px; margin-bottom: 15px;">
            <input type="text" id="novo_nome_premio" style="flex:1; padding:12px; border-radius:8px; border:1px solid #334155; background:var(--bg); color:white;" placeholder="Nome do prêmio...">
            <button onclick="adicionarPremio()" style="background:var(--blue); color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:bold;">Add</button>
        </div>
        <label style="display:flex; align-items:center; gap:8px; margin-bottom:15px; color:#94a3b8; font-size:14px; cursor:pointer;">
            <input type="checkbox" id="honra_merito" <?= !empty($partida->honra_merito) ? 'checked' : '' ?> onchange="alternarHonraMerito(this)" style="width:auto; margin:0;">
            🎖️ Honra ao Mérito (sem prêmio)
        </label>
        <div id="container-lista-premios"></div>
    </div>
</div>

<script>
let autoInterval = null;
let bloqueioBingo = false;
let isFetching = false;
let vitoriaDetectada = false;
let aguardandoAnimacao = false;

// Função de API robusta com cache bust
async function api(url) {
    try {
        const response = await fetch(url + (url.includes('?') ? '&' : '?') + 't=' + Date.now());
        if (!response.ok) return null;
        return await response.json();
    } catch (e) {
        return null;
    }
}

function getNumeroFormatado(numero) {
    if (!numero || numero == 0) return "--";
    const num = parseInt(numero);
    const letras = ['B', 'I', 'N', 'G', 'O'];
    const indice = Math.ceil(num / 15) - 1;
    return (letras[indice] || '') + "-" + num; 
}

function sortearProxima() {
    if(bloqueioBingo || isFetching) return;
    isFetching = true;
    
    api('ajax_sortear.php').then(data => {
        isFetching = false;
        if(data && data.numero) {
            const visor = document.getElementById('bola-atual');
            visor.innerText = getNumeroFormatado(data.numero);
            visor.classList.remove('animar-bola');
            void visor.offsetWidth; // Reset animation
            visor.classList.add('animar-bola');

            const bolaEl = document.getElementById('bola-' + data.numero);
            if(bolaEl) bolaEl.classList.add('sorteada');

            if(data.bingo) {
                aguardandoAnimacao = true;
                pararAutomatico();
                setTimeout(() => { 
                    aguardandoAnimacao = false; 
                    monitorarStatusGeral(); 
                }, 1500); 
            }
        } else if (data && data.erro) {
            alert(data.erro);
            pararAutomatico();
        }
    });
}

function monitorarStatusGeral() {
    if (isFetching || aguardandoAnimacao) return;
    isFetching = true;

    api('ajax_status_host.php').then(data => {
        isFetching = false;
        if (!data) return;

        const totalVenc = parseInt(data.total_vencedores || 0);

        if (totalVenc > 0) {
            bloqueioBingo = true;
            pararAutomatico();
            
            const modal = document.getElementById('modal-vitoria');
            if(modal) modal.style.display = 'flex';
            
            const nomesEl = document.getElementById('nomes-vencedores-modal');
            if(nomesEl) {
                nomesEl.innerText = Array.isArray(data.vencedores) ? data.vencedores.join(', ') : data.vencedores;
            }

            atualizarVotosModal(data);
            vitoriaDetectada = true;
        } else if (vitoriaDetectada) {
            fecharModalVitoria();
        }
    }).catch(() => isFetching = false);
}

function atualizarVotosModal(data) {
    const lista = document.getElementById('lista-votos-detalhe');
    if (!lista || !data.votos_detalhes) return;

    let html = "";
    data.votos_detalhes.forEach(v => {
        let statusHtml = "";
        
        // Normaliza o valor vindo do banco (pedra_maior)
        const votoDoJogador = v.voto ? v.voto.toString().trim().toLowerCase() : "";
        const pedraNum = parseInt(v.numero_pedra);

        // 1. Se a pedra já foi sorteada e o número está no banco
        if (pedraNum > 0) {
            statusHtml = `<b style="background:#fbbf24; color:#000; padding:5px 12px; border-radius:8px; font-size:1.4em; border:2px solid #fff; box-shadow: 0 0 10px rgba(251,191,36,0.6);">🎲 PEDRA: ${pedraNum}</b>`;
        } 
        // 2. Se ele aceitou dividir
        else if (votoDoJogador === 'dividir') {
            statusHtml = `<span style="color:#22c55e; font-weight:bold; border:1px solid #22c55e; padding:4px 10px; border-radius:6px; background:rgba(34,197,94,0.1);">ACEITOU DIVIDIR</span>`;
        } 
        // 3. AQUI A CORREÇÃO: Verificando o termo exato do seu banco 'pedra_maior'
        else if (votoDoJogador === 'pedra' || votoDoJogador === 'pedra_maior') {
            statusHtml = `<span style="color:#2563eb; font-weight:bold; border:1px solid #2563eb; padding:4px 10px; border-radius:6px; background:rgba(37,99,235,0.1);">ESCOLHEU PEDRA MAIOR</span>`;
        } 
        // 4. Se ainda não houver voto registrado
        else {
            statusHtml = `<span style="color:#64748b; font-style:italic;">AGUARDANDO DECISÃO...</span>`;
        }

        html += `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; padding:12px; background:rgba(15,23,42,0.6); border-radius:10px; border:1px solid #334155;">
                <span style="font-weight:bold; color:#f8fafc; font-size:1.1em;">${esc(v.nome)}</span>
                <div style="display:flex; align-items:center;">${statusHtml}</div>
            </div>`;
    });
    
    if (lista.innerHTML !== html) {
        lista.innerHTML = html;
    }
}

function fecharModalVitoria() {
    const modal = document.getElementById('modal-vitoria');
    if(modal) modal.style.display = 'none';
    vitoriaDetectada = false;
    bloqueioBingo = false;
}

function alternarAutomatico() {
    if (autoInterval) { 
        pararAutomatico(); 
    } else {
        const ms = document.getElementById('intervalo').value;
        autoInterval = setInterval(sortearProxima, ms);
        const btn = document.getElementById('btn-auto');
        btn.innerText = "PARAR SORTEIO"; 
        btn.style.background = "var(--red)"; 
        btn.style.color = "white";
        sortearProxima();
    }
}

function pararAutomatico() {
    if(autoInterval) { clearInterval(autoInterval); autoInterval = null; }
    const btn = document.getElementById('btn-auto');
    if(btn) { 
        btn.innerText = "MODO AUTOMÁTICO"; 
        btn.style.background = "var(--accent)"; 
        btn.style.color = "var(--bg)"; 
    }
}

function carregarPremios() {
    api('ajax_lista_premios_host.php').then(data => {
        const container = document.getElementById('container-lista-premios');
        if (!container || !data) return;
        let html = "";
        data.forEach(p => {
            let statusTexto = p.status === 'entregue' ? `<span style="color:var(--green); font-size:12px;">🏆 PAGO A: ${esc(p.ganhador_nome)}</span>` :
                              p.status === 'em_jogo' ? `<b style="color:var(--accent); font-size:12px;">🔥 ATIVO</b>` :
                              `<button onclick="ativarPremio(${p.id})" style="padding:5px 10px; background:var(--blue); color:white; border:none; border-radius:4px; font-size:11px; cursor:pointer;">ATIVAR</button>`;
            
            html += `<div class="item-premio ${p.status === 'em_jogo' ? 'ativo' : ''}">
                        <span style="font-weight:bold">${esc(p.nome_premio)}</span>
                        <div>${statusTexto}</div>
                    </div>`;
        });
        container.innerHTML = html || '<p style="color:gray; font-size:12px;">Nenhum prêmio cadastrado.</p>';
    });
}

function desmarcarHonra() {
    const caixa = document.getElementById('honra_merito');
    if (caixa) caixa.checked = false;
}

function alternarHonraMerito(caixa) {
    api('ajax_honra_merito.php?ligado=' + (caixa.checked ? 1 : 0)).then(data => {
        if (!data || data.erro) {
            alert((data && data.erro) || 'Não foi possível alterar o modo Honra ao Mérito.');
            caixa.checked = !caixa.checked; // volta ao estado real
        } else {
            carregarPremios(); // o premio ativo (se havia) volta a pendente
        }
    });
}

// Escapa texto vindo do servidor antes de coloca-lo em innerHTML (evita XSS).
function esc(t) {
    return String(t).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function adicionarPremio() {
    const input = document.getElementById('novo_nome_premio');
    if (!input || !input.value) return;
    api('ajax_adicionar_premio.php?nome=' + encodeURIComponent(input.value)).then(data => {
        if (data && data.ativado) desmarcarHonra();
        input.value = ''; 
        carregarPremios(); 
    });
}

function ativarPremio(id) {
    api('ajax_ativar_premio.php?id=' + id).then(data => {
        if (data && data.erro) alert(data.erro);
        if (data && data.success) desmarcarHonra();
        carregarPremios();
    });
}

function mudarModo(val) {
    api('ajax_mudar_modo.php?modo=' + val).then(data => {
        if (data && data.erro) {
            alert(data.erro);
            location.reload(); // o seletor volta para o modo real da partida
        }
    });
}

function atualizarListaJogadores() {
    api('ajax_lista_jogadores.php').then(data => {
        const el = document.getElementById('nomes-jogadores');
        if(!el) return;
        
        // 'data' deve ser um array de strings ["Nome1", "Nome2"]
        if(Array.isArray(data) && data.length > 0) {
            el.innerHTML = "👥 JOGADORES ONLINE: <span style='color:white;'>" + data.map(esc).join(' | ') + "</span>";
        } else {
            el.innerText = "Aguardando jogadores entrarem...";
        }
    });
}

// Inicialização e Loops
setInterval(monitorarStatusGeral, 1500); 
setInterval(carregarPremios, 8000);
setInterval(atualizarListaJogadores, 5000);

atualizarListaJogadores();
carregarPremios();
</script>
</body>
</html>

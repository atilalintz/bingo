<?php
session_start();

// Define o link de retorno com base no tipo de usuário logado
$link_retorno = "index.php";
if (isset($_SESSION['is_host']) && $_SESSION['is_host'] === true) {
    $link_retorno = "sala_host.php";
} elseif (isset($_SESSION['usuario_id'])) {
    $link_retorno = "sala_jogador.php";
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajuda - Bingo Online</title>
    <style>
        :root {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --primary: #2563eb;
            --accent: #fbbc04;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            margin-bottom: 30px;
        }

        h1 { color: var(--accent); margin-bottom: 10px; }

        .btn-voltar {
            display: inline-block;
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            margin-bottom: 20px;
            transition: opacity 0.3s;
        }

        .btn-voltar:hover { opacity: 0.8; }

        section {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            border: 1px solid #334155;
        }

        h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary);
            margin-top: 0;
        }

        ul { padding-left: 20px; }
        li { margin-bottom: 10px; }

        /* Estilo do FAQ Accordion */
        .faq-item {
            border-bottom: 1px solid #334155;
            padding: 10px 0;
        }

        .faq-question {
            width: 100%;
            background: none;
            border: none;
            color: var(--text-main);
            text-align: left;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            color: var(--text-dim);
            font-size: 0.95em;
        }

        .faq-question::after {
            content: '▼';
            font-size: 0.7em;
            transition: transform 0.3s;
        }

        .faq-item.active .faq-question::after {
            transform: rotate(180deg);
        }

        .faq-item.active .faq-answer {
            max-height: 200px;
            padding-bottom: 10px;
        }

        .highlight { color: var(--accent); font-weight: bold; }

        @media (max-width: 600px) {
            body { padding: 10px; }
            h1 { font-size: 1.5em; }
        }
    </style>
</head>
<body>

<div class="container">
    <a href="<?= $link_retorno ?>" class="btn-voltar">⬅ Voltar para o Jogo</a>

    <header>
        <h1>📖 Guia do Bingo Online</h1>
        <p>Tudo o que você precisa saber para se divertir e ganhar!</p>
    </header>

    <section>
        <h2>🖱 Como Jogar</h2>
        <p>Ao entrar na sala, você receberá uma cartela exclusiva. O Host (quem criou a sala) irá sortear as bolas.</p>
        <ul>
            <li><span class="highlight">Marcação Manual:</span> Clique ou toque diretamente no número na sua cartela para marcá-lo com um círculo verde.</li>
            <li><span class="highlight">Conferir Cartela:</span> Esqueceu de marcar algo? Clique no botão "Conferir Minha Cartela" para que o sistema identifique e marque automaticamente as pedras que já saíram.</li>
        </ul>
    </section>

    <section>
        <h2>🎯 Modos de Vitória</h2>
        <p>O Host pode alterar o modo de vitória a qualquer momento. Fique atento ao topo da tela:</p>
        <ul>
            <li><strong>Cartela Cheia:</strong> Você precisa marcar todos os 24 números (o centro é livre).</li>
            <li><strong>Linha:</strong> Basta completar qualquer uma das 5 linhas horizontais.</li>
            <li><strong>Coluna:</strong> Basta completar qualquer uma das 5 colunas verticais.</li>
            <li><strong>Diagonal:</strong> Complete uma das duas grandes diagonais da cartela.</li>
        </ul>
    </section>

    <section>
        <h2>🤝 Sistema de Empate</h2>
        <p>Se dois ou mais jogadores gritarem "Bingo" na mesma bola, o sistema entra em modo de votação:</p>
        <ul>
            <li><strong>Dividir Prêmio:</strong> Os ganhadores concordam em encerrar o jogo e dividir a vitória.</li>
            <li><strong>Pedra Maior:</strong> Os ganhadores decidem disputar quem tira a maior bola no próximo sorteio individual.</li>
        </ul>
        <p><em>Nota: Se não houver consenso, o Host tem o poder final de decisão.</em></p>
    </section>

    <section>
        <h2>🎲 Pedra Maior</h2>
        <p>Caso o desempate por "Pedra Maior" seja escolhido, cada ganhador receberá uma pedra aleatória na tela. Quem tiver o <span class="highlight">maior número</span> é o vencedor único da rodada.</p>
    </section>

    <section>
        <h2>🛠 Configurações do Host</h2>
        <p>Se você for o Host, você tem controles exclusivos:</p>
        <ul>
            <li><strong>Automático:</strong> Define um intervalo (3s, 5s, 10s) para o sistema sortear sozinho.</li>
            <li><strong>Reset:</strong> Limpa todo o histórico de sorteios para começar uma rodada do zero na mesma sala.</li>
        </ul>
    </section>

    <section>
        <h2>❓ Dúvidas Frequentes (FAQ)</h2>
        
        <div class="faq-item">
            <button class="faq-question">A marcação automática dá bingo sozinha?</button>
            <div class="faq-answer">
                Não. O sistema apenas ajuda a marcar visualmente. Para vencer, o banco de dados verifica se você completou o objetivo do modo de jogo atual.
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">O que acontece se eu sair da página sem querer?</button>
            <div class="faq-answer">
                Basta entrar na sala novamente com o mesmo nome. Sua cartela e marcações estarão salvas enquanto a partida durar.
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">Por que minha pedra maior não aparece?</button>
            <div class="faq-answer">
                A pedra só é gerada quando o Host clica em "Iniciar Pedra Maior" após a votação de empate ser concluída.
            </div>
        </div>
    </section>
</div>

<script>
    // Lógica do Accordion (FAQ)
    document.querySelectorAll('.faq-question').forEach(button => {
        button.addEventListener('click', () => {
            const faqItem = button.parentElement;
            
            // Fecha outros itens abertos (opcional)
            document.querySelectorAll('.faq-item').forEach(item => {
                if (item !== faqItem) item.classList.remove('active');
            });

            faqItem.classList.toggle('active');
        });
    });
</script>

</body>
</html>

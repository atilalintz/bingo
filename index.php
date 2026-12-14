<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo Online - Início</title>
    <style>
        /* Ajuste para o tema escuro do restante do sistema */
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background-color: #0f172a; /* Azul escuro profundo */
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        .container {
            background: #1e293b; /* Cor dos cards do sistema */
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            text-align: center;
            width: 90%;
            max-width: 400px;
            border: 1px solid #334155;
        }

        h1 { 
            color: #fbbf24; /* Amarelo ouro para destaque */
            margin-bottom: 0.5rem; 
            font-size: 2.2rem;
        }

        p { color: #94a3b8; margin-bottom: 2rem; }

        .btn {
            display: block;
            width: 100%;
            padding: 18px;
            margin: 15px 0;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .btn-host { 
            background-color: #2563eb; 
            color: white; 
            box-shadow: 0 4px 0 #1d4ed8;
        }
        .btn-host:hover { transform: translateY(-2px); background-color: #3b82f6; }
        .btn-host:active { transform: translateY(2px); box-shadow: none; }
        
        .btn-player { 
            background-color: #22c55e; 
            color: white;
            box-shadow: 0 4px 0 #16a34a;
        }
        .btn-player:hover { transform: translateY(-2px); background-color: #4ade80; }
        .btn-player:active { transform: translateY(2px); box-shadow: none; }

        /* Botão de Ajuda Flutuante */
        .btn-ajuda-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #fbbf24;
            color: #0f172a;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 24px;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.4);
            transition: all 0.3s ease;
            border: 2px solid white;
        }
        .btn-ajuda-float:hover {
            transform: scale(1.1) rotate(10deg);
        }

        .footer { 
            margin-top: 2rem; 
            font-size: 11px; 
            color: #64748b; 
        }

        .link-ajuda {
            color: #fbbf24;
            text-decoration: none;
            font-weight: bold;
            display: block;
            margin-top: 10px;
            font-size: 14px;
        }
        .link-ajuda:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <h1>Bingo Online 🎲</h1>
    <p>Prepare sua cartela e boa sorte!</p>

    <a href="criar_sala.php" class="btn btn-host">CRIAR NOVA SALA</a>

    <a href="entrar_sala.php" class="btn btn-player">ENTRAR EM UMA SALA</a>

    <a href="ajuda.php" class="link-ajuda">Precisa de ajuda? Clique aqui</a>

    <div class="footer">
        Desenvolvido para estudos em PHP + MariaDB<br>
        © 2026 - Sistema de Bingo
    </div>
</div>

<a href="ajuda.php" class="btn-ajuda-float" title="Página de Ajuda">?</a>

</body>
</html>

<?php
require_once __DIR__ . '/includes/auth.php';
iniciarSessao();

http_response_code(403);

$sessao    = dadosSessao();
$nome      = $sessao['nome'] ?? 'desconhecido';
$ip        = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$voltarUrl = usuarioLogado() ? urlPainel(perfilUsuario()) : BASE_URL . '/login.php';

$linhas = [
    '> ACESSO NEGADO',
    '> Endereço IP registrado: ' . $ip,
    '> Usuário identificado: ' . $nome,
    '> Iniciando rastreamento...',
    '> ...',
    '> ...',
    '> Brincadeira. Mas não tente de novo.',
    '> "Try hack the hacker?" — boa sorte com isso. 🦇',
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Acesso Negado</title>
    <style>
        html, body {
            margin: 0; height: 100%;
            background: #000; color: #00e676;
            font-family: 'Cascadia Code', 'Courier New', Consolas, monospace;
        }
        .scanlines::after {
            content: ""; position: fixed; inset: 0; pointer-events: none;
            background: repeating-linear-gradient(
                to bottom, rgba(0,0,0,0) 0, rgba(0,0,0,0) 2px,
                rgba(0,255,120,.04) 3px, rgba(0,0,0,0) 4px);
        }
        .wrap {
            max-width: 760px; margin: 0 auto; padding: 8vh 1.5rem 4rem;
            min-height: 100%; box-sizing: border-box;
        }
        .term {
            border: 1px solid #0c3; border-radius: 6px;
            background: rgba(0,30,10,.35);
            box-shadow: 0 0 40px rgba(0,230,118,.15);
            padding: 1.25rem 1.5rem; min-height: 320px;
        }
        .term-bar {
            display: flex; gap: 6px; margin-bottom: 1rem;
            border-bottom: 1px solid #0c3; padding-bottom: .75rem;
        }
        .dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
        .dot.r { background: #ff5252; } .dot.y { background: #ffca28; } .dot.g { background: #00e676; }
        .term-title { margin-left: auto; font-size: .8rem; opacity: .7; }
        .line { white-space: pre-wrap; line-height: 1.7; text-shadow: 0 0 6px rgba(0,230,118,.6); }
        .danger { color: #ff5252; text-shadow: 0 0 6px rgba(255,82,82,.6); font-weight: 700; }
        #cursor {
            display: inline-block; width: 9px; height: 1.1em; background: #00e676;
            vertical-align: -2px; animation: blink 1s steps(1) infinite;
        }
        @keyframes blink { 50% { opacity: 0; } }
        .back {
            display: none; margin-top: 2rem;
        }
        .back a {
            color: #00e676; text-decoration: none; border: 1px solid #0c3;
            padding: .5rem 1rem; border-radius: 4px; font-size: .9rem;
            transition: background .2s;
        }
        .back a:hover { background: rgba(0,230,118,.12); }
    </style>
</head>
<body class="scanlines">
    <div class="wrap">
        <div class="term">
            <div class="term-bar">
                <span class="dot r"></span><span class="dot y"></span><span class="dot g"></span>
                <span class="term-title">root@batrecon:~# trace --intruder</span>
            </div>
            <div id="output"></div><span id="cursor"></span>
        </div>
        <div class="back" id="backBtn">
            <a href="<?= htmlspecialchars($voltarUrl) ?>">&larr; Voltar para área segura</a>
        </div>
    </div>

    <script>
        const linhas = <?= json_encode($linhas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const output = document.getElementById('output');
        const cursor = document.getElementById('cursor');
        const backBtn = document.getElementById('backBtn');

        let li = 0;

        function escapeHtml(s) {
            return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function digitarLinha() {
            if (li >= linhas.length) {
                cursor.style.display = 'none';
                backBtn.style.display = 'block';
                return;
            }
            const texto = linhas[li];
            const ehDanger = texto.indexOf('ACESSO NEGADO') !== -1;
            const div = document.createElement('div');
            div.className = 'line' + (ehDanger ? ' danger' : '');
            output.appendChild(div);

            let ci = 0;
            const timer = setInterval(() => {
                div.innerHTML = escapeHtml(texto.slice(0, ci + 1));
                ci++;
                if (ci >= texto.length) {
                    clearInterval(timer);
                    li++;
                    const pausa = texto.trim() === '> ...' ? 650 : 320;
                    setTimeout(digitarLinha, pausa);
                }
            }, 28);
        }

        setTimeout(digitarLinha, 700);
    </script>
</body>
</html>

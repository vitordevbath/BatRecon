<?php
require_once __DIR__ . '/includes/auth.php';
iniciarSessao();

if (usuarioLogado()) {
    header('Location: ' . urlPainel(perfilUsuario()));
    exit;
}

$erro     = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailVal = trim($_POST['email'] ?? '');
    $senha    = $_POST['senha'] ?? '';

    if ($emailVal === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        $pdo  = getConnection();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$emailVal]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario'] = [
                'id'         => (int) $usuario['id'],
                'nome'       => $usuario['nome'],
                'email'      => $usuario['email'],
                'perfil'     => $usuario['perfil'],
                'cliente_id' => $usuario['cliente_id'] !== null ? (int) $usuario['cliente_id'] : null,
            ];
            header('Location: ' . urlPainel($usuario['perfil']));
            exit;
        }

        $erro = 'Credenciais inválidas. Acesso negado.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesso — BatRecon Security</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --rs-bg: #0d1117; --rs-surface: #161b22; --rs-surface-2: #1c2330;
            --rs-border: #2d333b; --rs-accent: #00e676; --rs-text: #c9d1d9; --rs-muted: #8b949e;
        }
        body {
            background:
                radial-gradient(circle at 20% 10%, rgba(0,230,118,.08), transparent 40%),
                radial-gradient(circle at 90% 90%, rgba(0,230,118,.05), transparent 40%),
                var(--rs-bg);
            color: var(--rs-text);
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
        }
        .login-card {
            background: var(--rs-surface);
            border: 1px solid var(--rs-border);
            border-radius: 14px;
            width: 100%; max-width: 420px;
            box-shadow: 0 18px 60px rgba(0,0,0,.55);
            overflow: hidden;
        }
        .login-head {
            background: var(--rs-surface-2);
            border-bottom: 1px solid var(--rs-border);
            padding: 1.5rem;
        }
        .brand { font-weight: 700; letter-spacing: .5px; font-size: 1.4rem; }
        .brand .text-accent { color: var(--rs-accent); }
        .terminal-line {
            font-family: 'Cascadia Code', Consolas, monospace;
            color: var(--rs-accent);
            font-size: .82rem;
            margin: .75rem 0 0;
        }
        .terminal-line .cursor {
            display: inline-block; width: 8px; height: 1em;
            background: var(--rs-accent); margin-left: 2px;
            vertical-align: -2px; animation: blink 1s steps(1) infinite;
        }
        @keyframes blink { 50% { opacity: 0; } }
        .form-control {
            background: var(--rs-surface-2); border: 1px solid var(--rs-border); color: var(--rs-text);
        }
        .form-control:focus {
            background: var(--rs-surface-2); color: var(--rs-text);
            border-color: var(--rs-accent); box-shadow: 0 0 0 .2rem rgba(0,230,118,.15);
        }
        .form-control::placeholder { color: var(--rs-muted); }
        .input-group-text {
            background: var(--rs-surface-2); border: 1px solid var(--rs-border); color: var(--rs-accent);
        }
        .btn-accent {
            background: var(--rs-accent); color: #0d1117; font-weight: 600; border: none;
        }
        .btn-accent:hover { background: #00c853; color: #0d1117; }
        .text-muted { color: var(--rs-muted) !important; }
        a { color: var(--rs-accent); }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-head text-center">
            <div class="brand">
                <i class="bi bi-shield-shaded text-accent"></i>
                Bat<span class="text-accent">Recon</span> Security
            </div>
            <p class="terminal-line mb-0">&gt; autenticação requerida<span class="cursor"></span></p>
        </div>

        <div class="p-4">
            <?php if ($erro !== ''): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="bi bi-exclamation-octagon"></i> <?= htmlspecialchars($erro) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label small text-muted">E-mail</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="voce@empresa.com"
                               value="<?= htmlspecialchars($emailVal) ?>" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small text-muted">Senha</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-accent w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Entrar
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Uso interno / fins acadêmicos &middot; &copy; <?= date('Y') ?> BatRecon Security
            </p>
        </div>
    </div>
</body>
</html>

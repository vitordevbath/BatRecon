<?php
require_once __DIR__ . '/auth.php';
iniciarSessao();

$pageTitle  = $pageTitle  ?? 'BatRecon Security';
$activePage = $activePage ?? '';
$sessao     = dadosSessao();
$perfil     = perfilUsuario();

function navActive(string $page, string $current): string
{
    return $page === $current ? ' active' : '';
}

$menusPorPerfil = [
    'admin' => [
        ['index',         'index.php',         'bi-speedometer2',        'Dashboard',      false],
        ['clientes',      'clientes.php',      'bi-people',              'Clientes',       false],
        ['servicos',      'servicos.php',      'bi-list-check',          'Serviços',       false],
        ['contratos',     'contratos.php',     'bi-file-earmark-text',   'Contratos',      false],
        ['novo_contrato', 'novo_contrato.php', 'bi-plus-lg',             'Novo Contrato',  true],
    ],
    'cliente_ativo' => [
        ['index',     'index.php',     'bi-speedometer2',      'Painel',         false],
        ['contratos', 'contratos.php', 'bi-file-earmark-text', 'Meus Contratos', false],
        ['suporte',   'suporte.php',   'bi-life-preserver',    'Suporte',        false],
    ],
    'visitante' => [
        ['index', 'index.php', 'bi-grid-3x3-gap', 'Catálogo', false],
    ],
];
$menu = $menusPorPerfil[$perfil] ?? [];

$rotuloPerfil = [
    'admin'         => 'Administrador',
    'cliente_ativo' => 'Cliente',
    'visitante'     => 'Visitante',
][$perfil] ?? 'Convidado';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> — BatRecon Security</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --rs-bg:        #0d1117;
            --rs-surface:   #161b22;
            --rs-surface-2: #1c2330;
            --rs-border:    #2d333b;
            --rs-accent:    #00e676;
            --rs-accent-2:  #ff5252;
            --rs-text:      #c9d1d9;
            --rs-muted:     #8b949e;
        }
        body {
            background: var(--rs-bg);
            color: var(--rs-text);
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
        }
        .navbar-brand { font-weight: 700; letter-spacing: .5px; }
        .navbar-brand .text-accent { color: var(--rs-accent); }
        .navbar {
            background: var(--rs-surface) !important;
            border-bottom: 1px solid var(--rs-border);
        }
        .navbar .nav-link { color: var(--rs-muted) !important; }
        .navbar .nav-link:hover,
        .navbar .nav-link.active { color: var(--rs-accent) !important; }
        .card, .table, .modal-content {
            background: var(--rs-surface);
            border: 1px solid var(--rs-border);
            color: var(--rs-text);
        }
        .card-header { background: var(--rs-surface-2); border-bottom: 1px solid var(--rs-border); }
        .table { --bs-table-bg: var(--rs-surface); color: var(--rs-text); }
        .table > :not(caption) > * > * { background: transparent; color: var(--rs-text); }
        .table-hover > tbody > tr:hover > * {
            background: var(--rs-surface-2) !important;
            color: #fff;
        }
        .form-control, .form-select {
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border);
            color: var(--rs-text);
        }
        .form-control:focus, .form-select:focus {
            background: var(--rs-surface-2);
            color: var(--rs-text);
            border-color: var(--rs-accent);
            box-shadow: 0 0 0 .2rem rgba(0,230,118,.15);
        }
        .form-control::placeholder { color: var(--rs-muted); }
        .text-muted { color: var(--rs-muted) !important; }
        .btn-accent {
            background: var(--rs-accent);
            color: #0d1117;
            font-weight: 600;
            border: none;
        }
        .btn-accent:hover { background: #00c853; color: #0d1117; }
        a { color: var(--rs-accent); }
        .stat-card .stat-icon { font-size: 2.2rem; opacity: .9; }
        .stat-card .stat-value { font-size: 1.9rem; font-weight: 700; }
        .user-chip {
            color: var(--rs-text);
            border: 1px solid var(--rs-border);
            background: var(--rs-surface-2);
            border-radius: 2rem;
            padding: .25rem .75rem;
        }
        .user-chip .perfil-tag { color: var(--rs-accent); }
        footer.rs-footer {
            border-top: 1px solid var(--rs-border);
            color: var(--rs-muted);
            background: var(--rs-surface);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shield-shaded text-accent"></i>
                Bat<span class="text-accent">Recon</span> Security
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto">
                    <?php foreach ($menu as [$chave, $href, $icone, $rotulo, $isBotao]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $isBotao ? ' btn btn-accent ms-lg-3 px-3' : navActive($chave, $activePage) ?>"
                               href="<?= htmlspecialchars($href) ?>">
                                <i class="bi <?= $icone ?>"></i> <?= htmlspecialchars($rotulo) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($sessao)): ?>
                    <div class="d-flex align-items-center gap-3">
                        <span class="user-chip small">
                            <i class="bi bi-person-circle text-accent"></i>
                            <?= htmlspecialchars($sessao['nome'] ?? '') ?>
                            <span class="perfil-tag">· <?= htmlspecialchars($rotuloPerfil) ?></span>
                        </span>
                        <a class="nav-link p-0" href="<?= BASE_URL ?>/logout.php" title="Sair">
                            <i class="bi bi-box-arrow-right"></i> Sair
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container py-4">

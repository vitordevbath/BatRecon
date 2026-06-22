<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('cliente_ativo');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo       = getConnection();
$sessao    = dadosSessao();
$clienteId = (int) ($sessao['cliente_id'] ?? 0);

$stmtCli = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
$stmtCli->execute([$clienteId]);
$cliente = $stmtCli->fetch();

$stmt = $pdo->prepare("
    SELECT c.id, c.data_inicio, c.status, c.desconto_pct,
           COALESCE(SUM(s.preco * cs.quantidade), 0) AS subtotal
    FROM contratos c
    LEFT JOIN contrato_servicos cs ON cs.contrato_id = c.id
    LEFT JOIN servicos s           ON s.id = cs.servico_id
    WHERE c.cliente_id = ?
    GROUP BY c.id, c.data_inicio, c.status, c.desconto_pct
    ORDER BY c.data_inicio DESC
");
$stmt->execute([$clienteId]);
$contratos = $stmt->fetchAll();

$totalContratos = count($contratos);
$contratosAtivos = 0;
$valorAtivos     = 0.0;
$proximoServico  = null;

foreach ($contratos as $c) {
    if ($c['status'] === 'Ativo') {
        $contratosAtivos++;
        $subtotal     = (float) $c['subtotal'];
        $desconto     = calcularDesconto($subtotal, (float) $c['desconto_pct']);
        $valorAtivos += $subtotal - $desconto;
    }
}

$stmtProx = $pdo->prepare("
    SELECT s.nome, s.categoria, c.data_inicio
    FROM contratos c
    JOIN contrato_servicos cs ON cs.contrato_id = c.id
    JOIN servicos s           ON s.id = cs.servico_id
    WHERE c.cliente_id = ? AND c.status = 'Ativo'
    ORDER BY c.data_inicio DESC
    LIMIT 1
");
$stmtProx->execute([$clienteId]);
$proximoServico = $stmtProx->fetch();

$statusBadge = [
    'Ativo' => 'bg-success', 'Concluído' => 'bg-secondary', 'Cancelado' => 'bg-danger',
];

$pageTitle  = 'Painel do Cliente';
$activePage = 'index';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0">
        <i class="bi bi-emoji-smile text-accent"></i>
        Olá, <?= htmlspecialchars($cliente['nome'] ?? $sessao['nome']) ?>!
    </h1>
    <?php if ($cliente): ?>
        <span class="text-muted small"><i class="bi bi-building"></i> <?= htmlspecialchars($cliente['empresa']) ?></span>
    <?php endif; ?>
</div>

<?php if (!$cliente): ?>
    <div class="alert alert-warning">
        Seu usuário ainda não está vinculado a um cliente. Fale com a equipe BatRecon.
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-file-earmark-text stat-icon text-accent me-3"></i>
                <div>
                    <div class="stat-value"><?= $contratosAtivos ?></div>
                    <div class="text-muted">Contratos ativos <span class="small">(de <?= $totalContratos ?>)</span></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-cash-coin stat-icon text-accent me-3"></i>
                <div>
                    <div class="stat-value"><?= formatarMoeda($valorAtivos) ?></div>
                    <div class="text-muted">Investimento em contratos ativos</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-shield-check stat-icon text-accent me-3"></i>
                <div>
                    <?php if ($proximoServico): ?>
                        <div class="stat-value" style="font-size:1.1rem;"><?= htmlspecialchars($proximoServico['nome']) ?></div>
                        <div class="text-muted">Serviço em destaque (<?= htmlspecialchars($proximoServico['categoria']) ?>)</div>
                    <?php else: ?>
                        <div class="stat-value" style="font-size:1.1rem;">—</div>
                        <div class="text-muted">Nenhum serviço ativo no momento</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-activity text-accent"></i> Status geral</div>
    <div class="card-body">
        <?php if ($totalContratos === 0): ?>
            <p class="text-muted mb-3">Você ainda não possui contratos registrados.</p>
        <?php else: ?>
            <p class="mb-3">
                Você tem <strong><?= $contratosAtivos ?></strong> contrato(s) ativo(s)
                e <strong><?= $totalContratos ?></strong> no total.
            </p>
        <?php endif; ?>
        <a href="contratos.php" class="btn btn-accent">
            <i class="bi bi-folder2-open"></i> Ver meus contratos
        </a>
        <a href="suporte.php" class="btn btn-outline-light ms-2">
            <i class="bi bi-life-preserver"></i> Abrir chamado
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

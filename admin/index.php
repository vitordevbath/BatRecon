<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo = getConnection();

$totalClientes = (int) $pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn();

$contratosAtivos = (int) $pdo->query(
    "SELECT COUNT(*) FROM contratos WHERE status = 'Ativo'"
)->fetchColumn();

$totalContratos = (int) $pdo->query('SELECT COUNT(*) FROM contratos')->fetchColumn();

$sqlReceita = "
    SELECT c.id, c.desconto_pct,
           COALESCE(SUM(s.preco * cs.quantidade), 0) AS subtotal
    FROM contratos c
    LEFT JOIN contrato_servicos cs ON cs.contrato_id = c.id
    LEFT JOIN servicos s           ON s.id = cs.servico_id
    WHERE c.status <> 'Cancelado'
    GROUP BY c.id, c.desconto_pct
";
$receitaTotal = 0.0;
foreach ($pdo->query($sqlReceita) as $linha) {
    $subtotal      = (float) $linha['subtotal'];
    $desconto      = calcularDesconto($subtotal, (float) $linha['desconto_pct']);
    $receitaTotal += $subtotal - $desconto;
}

$sqlRecentes = "
    SELECT c.id, c.data_inicio, c.status, c.desconto_pct,
           cl.empresa, cl.nome,
           COALESCE(SUM(s.preco * cs.quantidade), 0) AS subtotal
    FROM contratos c
    JOIN clientes cl               ON cl.id = c.cliente_id
    LEFT JOIN contrato_servicos cs ON cs.contrato_id = c.id
    LEFT JOIN servicos s           ON s.id = cs.servico_id
    GROUP BY c.id, c.data_inicio, c.status, c.desconto_pct, cl.empresa, cl.nome
    ORDER BY c.data_inicio DESC, c.id DESC
    LIMIT 5
";
$contratosRecentes = $pdo->query($sqlRecentes)->fetchAll();

$statusBadge = [
    'Ativo'     => 'bg-success',
    'Concluído' => 'bg-secondary',
    'Cancelado' => 'bg-danger',
];

$pageTitle  = 'Dashboard';
$activePage = 'index';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-speedometer2 text-accent"></i> Dashboard</h1>
    <span class="text-muted small">Visão geral operacional — BatRecon Security</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-people stat-icon text-accent me-3"></i>
                <div>
                    <div class="stat-value"><?= $totalClientes ?></div>
                    <div class="text-muted">Clientes cadastrados</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-shield-check stat-icon text-accent me-3"></i>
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
                    <div class="stat-value"><?= formatarMoeda($receitaTotal) ?></div>
                    <div class="text-muted">Receita total (não cancelados)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-clock-history text-accent"></i> Contratos mais recentes</span>
        <a href="contratos.php" class="small">Ver todos &rarr;</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Data início</th>
                        <th>Status</th>
                        <th class="text-end">Valor total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($contratosRecentes)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Nenhum contrato cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($contratosRecentes as $c): ?>
                        <?php
                            $subtotal = (float) $c['subtotal'];
                            $desconto = calcularDesconto($subtotal, (float) $c['desconto_pct']);
                            $total    = $subtotal - $desconto;
                            $badge    = $statusBadge[$c['status']] ?? 'bg-secondary';
                        ?>
                        <tr>
                            <td class="text-muted">#<?= (int) $c['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($c['empresa']) ?></strong><br>
                                <span class="small text-muted"><?= htmlspecialchars($c['nome']) ?></span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($c['data_inicio'])) ?></td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($c['status']) ?></span></td>
                            <td class="text-end"><?= formatarMoeda($total) ?></td>
                            <td class="text-end">
                                <a href="contrato_detalhe.php?id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-light">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

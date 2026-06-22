<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo = getConnection();

$sql = "
    SELECT c.id, c.data_inicio, c.status, c.desconto_pct,
           cl.empresa, cl.nome,
           COALESCE(SUM(s.preco * cs.quantidade), 0) AS subtotal,
           COUNT(cs.id) AS qtd_servicos
    FROM contratos c
    JOIN clientes cl               ON cl.id = c.cliente_id
    LEFT JOIN contrato_servicos cs ON cs.contrato_id = c.id
    LEFT JOIN servicos s           ON s.id = cs.servico_id
    GROUP BY c.id, c.data_inicio, c.status, c.desconto_pct, cl.empresa, cl.nome
    ORDER BY c.data_inicio DESC, c.id DESC
";
$contratos = $pdo->query($sql)->fetchAll();

$statusBadge = [
    'Ativo'     => 'bg-success',
    'Concluído' => 'bg-secondary',
    'Cancelado' => 'bg-danger',
];

$pageTitle  = 'Contratos';
$activePage = 'contratos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-file-earmark-text text-accent"></i> Contratos</h1>
    <a href="novo_contrato.php" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Novo contrato</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Data início</th>
                        <th>Serviços</th>
                        <th>Status</th>
                        <th class="text-end">Valor total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($contratos)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Nenhum contrato cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($contratos as $c): ?>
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
                            <td><span class="badge bg-dark border"><?= (int) $c['qtd_servicos'] ?> serviço(s)</span></td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($c['status']) ?></span></td>
                            <td class="text-end"><?= formatarMoeda($total) ?></td>
                            <td class="text-end">
                                <a href="contrato_detalhe.php?id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-light">
                                    <i class="bi bi-eye"></i> Detalhe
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

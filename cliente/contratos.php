<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('cliente_ativo');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo       = getConnection();
$sessao    = dadosSessao();
$clienteId = (int) ($sessao['cliente_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT c.id, c.data_inicio, c.status, c.desconto_pct, c.observacoes,
           COALESCE(SUM(s.preco * cs.quantidade), 0) AS subtotal
    FROM contratos c
    LEFT JOIN contrato_servicos cs ON cs.contrato_id = c.id
    LEFT JOIN servicos s           ON s.id = cs.servico_id
    WHERE c.cliente_id = ?
    GROUP BY c.id, c.data_inicio, c.status, c.desconto_pct, c.observacoes
    ORDER BY c.data_inicio DESC, c.id DESC
");
$stmt->execute([$clienteId]);
$contratos = $stmt->fetchAll();

$servicosPorContrato = [];
if (!empty($contratos)) {
    $ids          = array_column($contratos, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtServ = $pdo->prepare("
        SELECT cs.contrato_id, s.nome, s.categoria, s.preco, cs.quantidade
        FROM contrato_servicos cs
        JOIN servicos s ON s.id = cs.servico_id
        WHERE cs.contrato_id IN ($placeholders)
        ORDER BY s.nome
    ");
    $stmtServ->execute($ids);
    foreach ($stmtServ->fetchAll() as $row) {
        $servicosPorContrato[(int) $row['contrato_id']][] = $row;
    }
}

$statusBadge = [
    'Ativo' => 'bg-success', 'Concluído' => 'bg-secondary', 'Cancelado' => 'bg-danger',
];
$categoriaBadge = [
    'Rede' => 'bg-info text-dark', 'Web' => 'bg-primary', 'Mobile' => 'bg-warning text-dark',
    'Social Engineering' => 'bg-danger', 'Cloud' => 'bg-success',
];

$pageTitle  = 'Meus Contratos';
$activePage = 'contratos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-file-earmark-text text-accent"></i> Meus Contratos</h1>
    <span class="text-muted small"><?= count($contratos) ?> contrato(s)</span>
</div>

<?php if (empty($contratos)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Você ainda não possui contratos.
        <a href="suporte.php">Fale com a gente</a> para iniciar.
    </div>
<?php else: ?>
    <div class="row g-3">
    <?php foreach ($contratos as $c): ?>
        <?php
            $subtotal = (float) $c['subtotal'];
            $desconto = calcularDesconto($subtotal, (float) $c['desconto_pct']);
            $total    = $subtotal - $desconto;
            $badge    = $statusBadge[$c['status']] ?? 'bg-secondary';
            $servicos = $servicosPorContrato[(int) $c['id']] ?? [];
        ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-hash text-accent"></i> Contrato #<?= (int) $c['id'] ?></span>
                    <span class="badge <?= $badge ?>"><?= htmlspecialchars($c['status']) ?></span>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        <i class="bi bi-calendar3"></i> Início em <?= date('d/m/Y', strtotime($c['data_inicio'])) ?>
                    </p>

                    <h6 class="text-muted">Serviços contratados</h6>
                    <?php if (empty($servicos)): ?>
                        <p class="text-muted small">Nenhum serviço vinculado.</p>
                    <?php else: ?>
                        <ul class="list-unstyled mb-3">
                            <?php foreach ($servicos as $s): ?>
                                <?php $cBadge = $categoriaBadge[$s['categoria']] ?? 'bg-secondary'; ?>
                                <li class="d-flex justify-content-between border-bottom border-secondary py-1">
                                    <span>
                                        <?= htmlspecialchars($s['nome']) ?>
                                        <span class="badge <?= $cBadge ?> ms-1"><?= htmlspecialchars($s['categoria']) ?></span>
                                        <?php if ((int) $s['quantidade'] > 1): ?>
                                            <span class="text-muted small">×<?= (int) $s['quantidade'] ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="text-accent small"><?= formatarMoeda((float) $s['preco'] * (int) $s['quantidade']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary">
                        <span class="text-muted">
                            Total
                            <?php if ((float) $c['desconto_pct'] > 0): ?>
                                <span class="small">(desc. <?= number_format((float) $c['desconto_pct'], 0) ?>%)</span>
                            <?php endif; ?>
                        </span>
                        <span class="h5 mb-0 text-accent"><?= formatarMoeda($total) ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

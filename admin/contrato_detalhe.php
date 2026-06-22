<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo = getConnection();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT c.*, cl.nome, cl.empresa, cl.email, cl.telefone
    FROM contratos c
    JOIN clientes cl ON cl.id = c.cliente_id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$contrato = $stmt->fetch();

if (!$contrato) {
    $pageTitle  = 'Contrato não encontrado';
    $activePage = 'contratos';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-danger">Contrato não encontrado. <a href="contratos.php">Voltar à lista</a>.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtServ = $pdo->prepare("
    SELECT s.nome, s.categoria, s.preco, s.duracao_dias, cs.quantidade
    FROM contrato_servicos cs
    JOIN servicos s ON s.id = cs.servico_id
    WHERE cs.contrato_id = ?
    ORDER BY s.nome
");
$stmtServ->execute([$id]);

// Monta a lista de serviços do contrato linha a linha (iteração com while).
$servicos = [];
while ($linhaServico = $stmtServ->fetch()) {
    $servicos[] = $linhaServico;
}

$subtotal   = calcularSubtotal($servicos);
$descontoPc = (float) $contrato['desconto_pct'];
$desconto   = calcularDesconto($subtotal, $descontoPc);
$totalFinal = $subtotal - $desconto;
$maisCaro   = servicoMaisCaro($servicos);

$statusBadge = [
    'Ativo' => 'bg-success', 'Concluído' => 'bg-secondary', 'Cancelado' => 'bg-danger',
];
$categoriaBadge = [
    'Rede' => 'bg-info text-dark', 'Web' => 'bg-primary', 'Mobile' => 'bg-warning text-dark',
    'Social Engineering' => 'bg-danger', 'Cloud' => 'bg-success',
];
$badge = $statusBadge[$contrato['status']] ?? 'bg-secondary';

$pageTitle  = 'Contrato #' . $id;
$activePage = 'contratos';
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['novo'])): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> Contrato criado com sucesso!</div>
<?php endif; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0">
        <i class="bi bi-file-earmark-text text-accent"></i> Contrato #<?= (int) $contrato['id'] ?>
        <span class="badge <?= $badge ?> align-middle ms-2"><?= htmlspecialchars($contrato['status']) ?></span>
    </h1>
    <a href="contratos.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-building text-accent"></i> Cliente</div>
            <div class="card-body">
                <h5 class="mb-1"><?= htmlspecialchars($contrato['empresa']) ?></h5>
                <p class="text-muted mb-3"><?= htmlspecialchars($contrato['nome']) ?></p>
                <p class="mb-1"><i class="bi bi-envelope text-accent"></i> <?= htmlspecialchars($contrato['email']) ?></p>
                <p class="mb-3"><i class="bi bi-telephone text-accent"></i> <?= htmlspecialchars($contrato['telefone'] ?: '—') ?></p>
                <hr class="border-secondary">
                <p class="mb-1"><strong>Início:</strong> <?= date('d/m/Y', strtotime($contrato['data_inicio'])) ?></p>
                <p class="mb-1"><strong>Desconto:</strong> <?= number_format($descontoPc, 2, ',', '.') ?>%</p>
                <?php if (!empty($maisCaro)): ?>
                    <p class="mb-0"><strong>Serviço de maior valor:</strong><br>
                        <span class="text-accent"><?= htmlspecialchars($maisCaro['nome']) ?></span>
                        (<?= formatarMoeda((float) $maisCaro['preco']) ?>)
                    </p>
                <?php endif; ?>
                <?php if (!empty($contrato['observacoes'])): ?>
                    <hr class="border-secondary">
                    <p class="mb-1"><strong>Observações:</strong></p>
                    <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($contrato['observacoes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-check text-accent"></i> Serviços contratados</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Serviço</th>
                                <th>Categoria</th>
                                <th class="text-center">Qtd</th>
                                <th class="text-end">Preço unit.</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($servicos)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Nenhum serviço vinculado.</td></tr>
                        <?php else: ?>
                            <?php foreach ($servicos as $s): ?>
                                <?php
                                    $cBadge = $categoriaBadge[$s['categoria']] ?? 'bg-secondary';
                                    $linha  = (float) $s['preco'] * (int) $s['quantidade'];
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['nome']) ?></td>
                                    <td><span class="badge <?= $cBadge ?>"><?= htmlspecialchars($s['categoria']) ?></span></td>
                                    <td class="text-center"><?= (int) $s['quantidade'] ?></td>
                                    <td class="text-end"><?= formatarMoeda((float) $s['preco']) ?></td>
                                    <td class="text-end"><?= formatarMoeda($linha) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-end">Subtotal</td>
                                <td class="text-end"><?= formatarMoeda($subtotal) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end">Desconto (<?= number_format($descontoPc, 2, ',', '.') ?>%)</td>
                                <td class="text-end text-danger">- <?= formatarMoeda($desconto) ?></td>
                            </tr>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end h5 mb-0">Total final</td>
                                <td class="text-end h5 mb-0 text-accent"><?= formatarMoeda($totalFinal) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

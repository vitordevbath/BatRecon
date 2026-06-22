<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo = getConnection();

$categorias = ['Rede', 'Web', 'Mobile', 'Social Engineering', 'Cloud'];

$categoriaBadge = [
    'Rede'               => 'bg-info text-dark',
    'Web'                => 'bg-primary',
    'Mobile'             => 'bg-warning text-dark',
    'Social Engineering' => 'bg-danger',
    'Cloud'              => 'bg-success',
];

$filtro = $_GET['categoria'] ?? '';
if ($filtro !== '' && !in_array($filtro, $categorias, true)) {
    $filtro = '';
}

$servicos = $pdo->query('SELECT * FROM servicos ORDER BY nome ASC')->fetchAll();

$listaExibida = $filtro === ''
    ? $servicos
    : filtrarPorCategoria($servicos, $filtro);

$destaque = servicoMaisCaro($servicos);

$pageTitle  = 'Serviços';
$activePage = 'servicos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-list-check text-accent"></i> Catálogo de Serviços</h1>
    <?php if (!empty($destaque)): ?>
        <span class="text-muted small">
            <i class="bi bi-star-fill text-warning"></i>
            Premium: <?= htmlspecialchars($destaque['nome']) ?> (<?= formatarMoeda((float) $destaque['preco']) ?>)
        </span>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="me-2"><i class="bi bi-funnel text-accent"></i> Filtrar:</span>
            <a href="servicos.php"
               class="btn btn-sm <?= $filtro === '' ? 'btn-accent' : 'btn-outline-light' ?>">Todas</a>
            <?php foreach ($categorias as $cat): ?>
                <a href="servicos.php?categoria=<?= urlencode($cat) ?>"
                   class="btn btn-sm <?= $filtro === $cat ? 'btn-accent' : 'btn-outline-light' ?>">
                    <?= htmlspecialchars($cat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3">
<?php if (empty($listaExibida)): ?>
    <div class="col-12">
        <div class="alert alert-warning">Nenhum serviço encontrado para esta categoria.</div>
    </div>
<?php else: ?>
    <?php foreach ($listaExibida as $servico): ?>
        <?php $badge = $categoriaBadge[$servico['categoria']] ?? 'bg-secondary'; ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title mb-0"><?= htmlspecialchars($servico['nome']) ?></h5>
                        <span class="badge <?= $badge ?>"><?= htmlspecialchars($servico['categoria']) ?></span>
                    </div>
                    <p class="card-text text-muted small flex-grow-1">
                        <?= htmlspecialchars($servico['descricao']) ?>
                    </p>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="h5 mb-0 text-accent"><?= formatarMoeda((float) $servico['preco']) ?></span>
                        <span class="small text-muted">
                            <i class="bi bi-clock"></i> <?= (int) $servico['duracao_dias'] ?> dia(s)
                        </span>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

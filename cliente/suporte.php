<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('cliente_ativo');

require_once __DIR__ . '/../includes/db.php';

$pdo       = getConnection();
$sessao    = dadosSessao();
$clienteId = (int) ($sessao['cliente_id'] ?? 0);

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assunto  = trim($_POST['assunto']  ?? '');
    $mensagem = trim($_POST['mensagem'] ?? '');

    if ($assunto === '') {
        $erros[] = 'Informe o assunto do chamado.';
    }
    if ($mensagem === '') {
        $erros[] = 'Descreva a sua mensagem.';
    }

    if (empty($erros)) {
        $stmt = $pdo->prepare(
            'INSERT INTO chamados (cliente_id, assunto, mensagem) VALUES (?, ?, ?)'
        );
        $stmt->execute([$clienteId, $assunto, $mensagem]);
        header('Location: suporte.php?ok=1');
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT id, assunto, mensagem, status, created_at
     FROM chamados WHERE cliente_id = ? ORDER BY created_at DESC, id DESC'
);
$stmt->execute([$clienteId]);
$chamados = $stmt->fetchAll();

$statusBadge = [
    'Aberto'       => 'bg-success',
    'Em andamento' => 'bg-warning text-dark',
    'Fechado'      => 'bg-secondary',
];

$pageTitle  = 'Suporte';
$activePage = 'suporte';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-life-preserver text-accent"></i> Suporte</h1>
    <span class="text-muted small"><?= count($chamados) ?> chamado(s)</span>
</div>

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> Chamado aberto com sucesso! Em breve entraremos em contato.</div>
<?php endif; ?>

<?php if (!empty($erros)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> Corrija os seguintes erros:
        <ul class="mb-0">
            <?php foreach ($erros as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle text-accent"></i> Abrir novo chamado</div>
            <div class="card-body">
                <form method="post" action="suporte.php">
                    <div class="mb-3">
                        <label class="form-label">Assunto *</label>
                        <input type="text" name="assunto" class="form-control" maxlength="200" required
                               value="<?= htmlspecialchars($_POST['assunto'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mensagem *</label>
                        <textarea name="mensagem" class="form-control" rows="5" required><?= htmlspecialchars($_POST['mensagem'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-accent">
                        <i class="bi bi-send"></i> Enviar chamado
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history text-accent"></i> Meus chamados</div>
            <div class="card-body">
                <?php if (empty($chamados)): ?>
                    <p class="text-muted mb-0">Você ainda não abriu nenhum chamado.</p>
                <?php else: ?>
                    <?php foreach ($chamados as $ch): ?>
                        <?php $badge = $statusBadge[$ch['status']] ?? 'bg-secondary'; ?>
                        <div class="border-bottom border-secondary pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong><?= htmlspecialchars($ch['assunto']) ?></strong>
                                <span class="badge <?= $badge ?>"><?= htmlspecialchars($ch['status']) ?></span>
                            </div>
                            <p class="text-muted small mb-1"><?= nl2br(htmlspecialchars($ch['mensagem'])) ?></p>
                            <span class="text-muted" style="font-size:.78rem;">
                                <i class="bi bi-calendar3"></i>
                                <?= date('d/m/Y H:i', strtotime($ch['created_at'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

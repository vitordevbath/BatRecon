<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';

$pdo     = getConnection();
$erros   = [];
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome']     ?? '');
    $empresa  = trim($_POST['empresa']  ?? '');
    $email    = trim($_POST['email']    ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    if ($nome === '') {
        $erros[] = 'O nome é obrigatório.';
    }
    if ($empresa === '') {
        $erros[] = 'A empresa é obrigatória.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }

    if (empty($erros)) {
        $stmt = $pdo->prepare(
            'INSERT INTO clientes (nome, empresa, email, telefone) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nome, $empresa, $email, $telefone]);
        $sucesso = true;
    }
}

$clientes = $pdo->query('SELECT * FROM clientes ORDER BY created_at DESC, id DESC')->fetchAll();

$pageTitle  = 'Clientes';
$activePage = 'clientes';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-people text-accent"></i> Clientes</h1>
    <span class="text-muted small"><?= count($clientes) ?> cliente(s) cadastrado(s)</span>
</div>

<?php if ($sucesso): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> Cliente cadastrado com sucesso!</div>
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

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-person-plus text-accent"></i> Novo cliente</div>
    <div class="card-body">
        <form method="post" action="clientes.php" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nome do contato *</label>
                <input type="text" name="nome" class="form-control" required
                       value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Empresa *</label>
                <input type="text" name="empresa" class="form-control" required
                       value="<?= htmlspecialchars($_POST['empresa'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">E-mail *</label>
                <input type="email" name="email" class="form-control" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Telefone</label>
                <input type="text" name="telefone" class="form-control"
                       value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-accent">
                    <i class="bi bi-save"></i> Cadastrar cliente
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-table text-accent"></i> Clientes cadastrados</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>Empresa</th>
                        <th>E-mail</th>
                        <th>Telefone</th>
                        <th>Desde</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($clientes)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Nenhum cliente cadastrado ainda.</td></tr>
                <?php else: ?>
                    <?php foreach ($clientes as $cliente): ?>
                        <tr>
                            <td class="text-muted">#<?= (int) $cliente['id'] ?></td>
                            <td><?= htmlspecialchars($cliente['nome']) ?></td>
                            <td><strong><?= htmlspecialchars($cliente['empresa']) ?></strong></td>
                            <td><?= htmlspecialchars($cliente['email']) ?></td>
                            <td><?= htmlspecialchars($cliente['telefone'] ?: '—') ?></td>
                            <td class="small text-muted"><?= date('d/m/Y', strtotime($cliente['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

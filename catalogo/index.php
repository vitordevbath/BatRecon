<?php
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo   = getConnection();
$erros = [];

$categorias = ['Rede', 'Web', 'Mobile', 'Social Engineering', 'Cloud'];
$categoriaBadge = [
    'Rede' => 'bg-info text-dark', 'Web' => 'bg-primary', 'Mobile' => 'bg-warning text-dark',
    'Social Engineering' => 'bg-danger', 'Cloud' => 'bg-success',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome        = trim($_POST['nome']         ?? '');
    $empresa     = trim($_POST['empresa']      ?? '');
    $email       = trim($_POST['email']        ?? '');
    $tipoServico = trim($_POST['tipo_servico'] ?? '');
    $descricao   = trim($_POST['descricao']    ?? '');

    if ($nome === '') {
        $erros[] = 'Informe o seu nome.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if ($tipoServico === '') {
        $erros[] = 'Informe o tipo de serviço desejado.';
    }
    if ($descricao === '') {
        $erros[] = 'Descreva o ambiente / a necessidade.';
    }

    if (empty($erros)) {
        $stmt = $pdo->prepare(
            'INSERT INTO demandas (nome, empresa, email, tipo_servico, descricao)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nome, $empresa, $email, $tipoServico, $descricao]);
        header('Location: index.php?enviado=1#demanda');
        exit;
    }
}

$filtro = $_GET['categoria'] ?? '';
if ($filtro !== '' && !in_array($filtro, $categorias, true)) {
    $filtro = '';
}

$servicos     = $pdo->query('SELECT * FROM servicos ORDER BY nome ASC')->fetchAll();
$listaExibida = $filtro === '' ? $servicos : filtrarPorCategoria($servicos, $filtro);

$sessao = dadosSessao();

$pageTitle  = 'Catálogo';
$activePage = 'index';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-grid-3x3-gap text-accent"></i> Catálogo de Serviços</h1>
    <a href="#demanda" class="btn btn-accent btn-sm"><i class="bi bi-stars"></i> Demanda personalizada</a>
</div>

<p class="text-muted">
    Conheça os serviços de pentest e Red Team da BatRecon Security. Não encontrou o que precisa?
    Envie uma <a href="#demanda">demanda personalizada</a>.
</p>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="me-2"><i class="bi bi-funnel text-accent"></i> Filtrar:</span>
            <a href="index.php" class="btn btn-sm <?= $filtro === '' ? 'btn-accent' : 'btn-outline-light' ?>">Todas</a>
            <?php foreach ($categorias as $cat): ?>
                <a href="index.php?categoria=<?= urlencode($cat) ?>"
                   class="btn btn-sm <?= $filtro === $cat ? 'btn-accent' : 'btn-outline-light' ?>">
                    <?= htmlspecialchars($cat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-5">
<?php if (empty($listaExibida)): ?>
    <div class="col-12"><div class="alert alert-warning">Nenhum serviço encontrado para esta categoria.</div></div>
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
                    <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($servico['descricao']) ?></p>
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

<div class="card" id="demanda">
    <div class="card-header"><i class="bi bi-stars text-accent"></i> Demanda Personalizada</div>
    <div class="card-body">
        <?php if (isset($_GET['enviado'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> Demanda enviada com sucesso! Nossa equipe entrará em contato.
            </div>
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

        <p class="text-muted">
            Precisa de um escopo sob medida? Conte o que você procura e desenhamos a operação ideal.
        </p>

        <form method="post" action="index.php#demanda" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Seu nome *</label>
                <input type="text" name="nome" class="form-control" required
                       value="<?= htmlspecialchars($_POST['nome'] ?? ($sessao['nome'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Empresa</label>
                <input type="text" name="empresa" class="form-control"
                       value="<?= htmlspecialchars($_POST['empresa'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">E-mail *</label>
                <input type="email" name="email" class="form-control" required
                       value="<?= htmlspecialchars($_POST['email'] ?? ($sessao['email'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Tipo de serviço desejado *</label>
                <input type="text" name="tipo_servico" class="form-control" list="tiposServico" required
                       placeholder="Ex.: Pentest Web, Red Team, Auditoria Cloud..."
                       value="<?= htmlspecialchars($_POST['tipo_servico'] ?? '') ?>">
                <datalist id="tiposServico">
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-12">
                <label class="form-label">Descrição do ambiente *</label>
                <textarea name="descricao" class="form-control" rows="4" required
                          placeholder="Descreva infraestrutura, aplicações, nº de ativos, objetivos..."><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-accent">
                    <i class="bi bi-send"></i> Enviar demanda
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

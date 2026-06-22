<?php
require_once __DIR__ . '/../includes/auth.php';
exigirPerfil('admin');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../functions/calculos.php';

$pdo     = getConnection();
$erros   = [];
$novoId  = null;

$clientes = $pdo->query('SELECT id, nome, empresa FROM clientes ORDER BY empresa')->fetchAll();
$servicos = $pdo->query('SELECT id, nome, categoria, preco FROM servicos ORDER BY nome')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId      = (int) ($_POST['cliente_id'] ?? 0);
    $dataInicio     = trim($_POST['data_inicio'] ?? '');
    $status         = $_POST['status'] ?? 'Ativo';
    $descontoPct    = (float) ($_POST['desconto_pct'] ?? 0);
    $observacoes    = trim($_POST['observacoes'] ?? '');
    $servicosIds    = $_POST['servicos'] ?? [];
    $quantidades    = $_POST['quantidade'] ?? [];

    if ($clienteId <= 0) {
        $erros[] = 'Selecione um cliente.';
    }
    if ($dataInicio === '') {
        $erros[] = 'Informe a data de início.';
    }
    if (!in_array($status, ['Ativo', 'Concluído', 'Cancelado'], true)) {
        $erros[] = 'Status inválido.';
    }
    if ($descontoPct < 0 || $descontoPct > 100) {
        $erros[] = 'O desconto deve estar entre 0 e 100%.';
    }
    if (empty($servicosIds)) {
        $erros[] = 'Selecione ao menos um serviço.';
    }

    $servicosEscolhidos = [];
    if (!empty($servicosIds)) {
        $mapaPrecos = [];
        foreach ($servicos as $s) {
            $mapaPrecos[(int) $s['id']] = (float) $s['preco'];
        }
        foreach ($servicosIds as $sid) {
            $sid = (int) $sid;
            if (isset($mapaPrecos[$sid])) {
                $qtd = max(1, (int) ($quantidades[$sid] ?? 1));
                $servicosEscolhidos[] = [
                    'servico_id' => $sid,
                    'preco'      => $mapaPrecos[$sid],
                    'quantidade' => $qtd,
                ];
            }
        }
    }

    if (!validarServicos($servicosEscolhidos)) {
        $erros[] = 'A lista de serviços é inválida (vazia ou com preço negativo).';
    }

    if (empty($erros)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO contratos (cliente_id, data_inicio, status, desconto_pct, observacoes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$clienteId, $dataInicio, $status, $descontoPct, $observacoes]);
            $novoId = (int) $pdo->lastInsertId();

            $stmtPivot = $pdo->prepare(
                'INSERT INTO contrato_servicos (contrato_id, servico_id, quantidade) VALUES (?, ?, ?)'
            );
            foreach ($servicosEscolhidos as $item) {
                $stmtPivot->execute([$novoId, $item['servico_id'], $item['quantidade']]);
            }

            $pdo->commit();

            header('Location: contrato_detalhe.php?id=' . $novoId . '&novo=1');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erros[] = 'Erro ao salvar o contrato: ' . $e->getMessage();
        }
    }
}

$categoriaBadge = [
    'Rede' => 'bg-info text-dark', 'Web' => 'bg-primary', 'Mobile' => 'bg-warning text-dark',
    'Social Engineering' => 'bg-danger', 'Cloud' => 'bg-success',
];

$pageTitle  = 'Novo Contrato';
$activePage = 'novo_contrato';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-file-earmark-plus text-accent"></i> Novo Contrato</h1>
    <a href="contratos.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>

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

<?php if (empty($clientes)): ?>
    <div class="alert alert-warning">
        Não há clientes cadastrados. <a href="clientes.php">Cadastre um cliente</a> antes de criar um contrato.
    </div>
<?php else: ?>
<form method="post" action="novo_contrato.php">
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-clipboard-data text-accent"></i> Dados do contrato</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Cliente *</label>
                        <select name="cliente_id" class="form-select" required>
                            <option value="">— selecione —</option>
                            <?php foreach ($clientes as $cl): ?>
                                <option value="<?= (int) $cl['id'] ?>"
                                    <?= (isset($_POST['cliente_id']) && (int)$_POST['cliente_id'] === (int)$cl['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cl['empresa']) ?> — <?= htmlspecialchars($cl['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Data de início *</label>
                        <input type="date" name="data_inicio" class="form-control" required
                               value="<?= htmlspecialchars($_POST['data_inicio'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['Ativo', 'Concluído', 'Cancelado'] as $st): ?>
                                <option value="<?= $st ?>"
                                    <?= (($_POST['status'] ?? 'Ativo') === $st) ? 'selected' : '' ?>>
                                    <?= $st ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Desconto (%)</label>
                        <input type="number" name="desconto_pct" class="form-control" min="0" max="100" step="0.01"
                               value="<?= htmlspecialchars($_POST['desconto_pct'] ?? '0') ?>">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Observações</label>
                        <textarea name="observacoes" class="form-control" rows="3"><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-list-check text-accent"></i> Serviços do contrato</div>
                <div class="card-body">
                    <?php $marcados = $_POST['servicos'] ?? []; ?>
                    <?php foreach ($servicos as $s): ?>
                        <?php
                            $sid     = (int) $s['id'];
                            $checked = in_array((string) $sid, array_map('strval', $marcados), true);
                            $badge   = $categoriaBadge[$s['categoria']] ?? 'bg-secondary';
                            $qtdVal  = $_POST['quantidade'][$sid] ?? 1;
                        ?>
                        <div class="d-flex align-items-center justify-content-between border-bottom border-secondary py-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicos[]"
                                       value="<?= $sid ?>" id="srv<?= $sid ?>" <?= $checked ? 'checked' : '' ?>>
                                <label class="form-check-label" for="srv<?= $sid ?>">
                                    <?= htmlspecialchars($s['nome']) ?>
                                    <span class="badge <?= $badge ?> ms-1"><?= htmlspecialchars($s['categoria']) ?></span>
                                    <span class="text-accent ms-1"><?= formatarMoeda((float) $s['preco']) ?></span>
                                </label>
                            </div>
                            <div style="width:90px;">
                                <input type="number" name="quantidade[<?= $sid ?>]" class="form-control form-control-sm"
                                       min="1" value="<?= htmlspecialchars((string) $qtdVal) ?>" title="Quantidade">
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-accent">
                            <i class="bi bi-save"></i> Criar contrato
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

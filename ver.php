<?php
// ===== Leitura de uma anotação =====
require_once 'auth.php';
$usuario = exigirLogin($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT a.*, c.nome AS categoria_nome, c.icone AS categoria_icone, c.cor AS categoria_cor, c.usa_projeto
                       FROM anotacoes a JOIN categorias c ON c.id = a.categoria_id
                       WHERE a.id = ? AND a.usuario_id = ?');
$stmt->execute([$id, $usuario['id']]);
$a = $stmt->fetch();

if (!$a) {
    flash('danger', 'Anotação não encontrada.');
    redirecionar('anotacoes.php');
}

$etiquetas = etiquetasDasAnotacoes($pdo, [$id])[$id];
$tituloPagina = $a['titulo'];
include 'includes/header.php';
?>
<?php if (isset($_GET['salvo'])): ?>
    <span class="d-none" data-limpar-rascunho="banco_ideias_rascunho_<?= $_GET['salvo'] === 'nova' ? 'nova' : $id ?>"></span>
<?php endif; ?>

<div class="container py-4">
    <nav aria-label="Você está em">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="inicio.php">Início</a></li>
            <li class="breadcrumb-item"><a href="anotacoes.php?categoria=<?= $a['categoria_id'] ?>"><?= e($a['categoria_nome']) ?></a></li>
            <li class="breadcrumb-item active text-truncate" aria-current="page" style="max-width: 50ch"><?= e($a['titulo']) ?></li>
        </ol>
    </nav>

    <?php if ($a['excluida_em']): ?>
        <div class="alert alert-warning"><i class="bi bi-trash"></i> Esta anotação está na lixeira desde <?= dataBr($a['excluida_em'], true) ?>.</div>
    <?php elseif ($a['arquivada']): ?>
        <div class="alert alert-secondary"><i class="bi bi-archive"></i> Esta anotação está arquivada e não aparece na listagem principal.</div>
    <?php endif; ?>

    <article class="card card-anotacao shadow-sm border-<?= e($a['categoria_cor']) ?>">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <div class="mb-2"><?= badgeCategoria($a['categoria_nome'], $a['categoria_icone'], $a['categoria_cor']) ?>
                        <?php if ($a['usa_projeto']) echo badgesProjeto($a); ?></div>
                    <h1 class="h2 fw-bold mb-1">
                        <?php if ($a['favorita']): ?><i class="bi bi-star-fill text-warning fs-4" title="Favorita"></i><?php endif; ?>
                        <?= e($a['titulo']) ?>
                    </h1>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-calendar3"></i> <?= dataBr($a['data_registro']) ?>
                        · criada em <?= dataBr($a['criado_em'], true) ?>
                        <?php if ($a['atualizado_em'] !== $a['criado_em']): ?>· atualizada em <?= dataBr($a['atualizado_em'], true) ?><?php endif; ?>
                    </p>
                </div>
                <?= botoesAcoes($a, false) ?>
            </div>

            <?php if ($a['referencia']): ?>
                <div class="bg-body-tertiary border rounded px-3 py-2 mb-3">
                    <i class="bi bi-bookmark text-<?= e($a['categoria_cor']) ?>" aria-hidden="true"></i>
                    <span class="small text-muted">Referência:</span>
                    <?php if (preg_match('#^https?://\S+$#', $a['referencia'])): ?>
                        <a href="<?= e($a['referencia']) ?>" target="_blank" rel="noopener noreferrer"><?= e($a['referencia']) ?></a>
                    <?php else: ?>
                        <?= e($a['referencia']) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="conteudo-anotacao"><?= markdown($a['conteudo']) ?></div>

            <?php if ($etiquetas): ?>
                <hr class="my-4">
                <div><i class="bi bi-hash text-muted" aria-hidden="true"></i> <?= linksEtiquetas($etiquetas) ?></div>
            <?php endif; ?>
        </div>
    </article>

    <div class="mt-3">
        <a href="anotacoes.php" class="btn btn-link px-0"><i class="bi bi-arrow-left"></i> Voltar para as anotações</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

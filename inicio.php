<?php
// ===== Início: central de organização =====
require_once 'auth.php';
$usuario = exigirLogin($pdo);
$uid = $usuario['id'];

// Totais gerais
$stmt = $pdo->prepare('SELECT
        COALESCE(SUM(excluida_em IS NULL AND arquivada = 0), 0) AS ativas,
        COALESCE(SUM(excluida_em IS NULL AND favorita = 1), 0)  AS favoritas,
        COALESCE(SUM(excluida_em IS NULL AND arquivada = 1), 0) AS arquivadas,
        COALESCE(SUM(excluida_em IS NOT NULL), 0)               AS lixeira
    FROM anotacoes WHERE usuario_id = ?');
$stmt->execute([$uid]);
$totais = array_map('intval', $stmt->fetch());

// Quantidade por categoria
$stmt = $pdo->prepare('SELECT c.id, c.nome, c.icone, c.cor, COUNT(*) AS total
    FROM anotacoes a JOIN categorias c ON c.id = a.categoria_id
    WHERE a.usuario_id = ? AND a.excluida_em IS NULL AND a.arquivada = 0
    GROUP BY c.id, c.nome, c.icone, c.cor ORDER BY total DESC, c.nome');
$stmt->execute([$uid]);
$porCategoria = $stmt->fetchAll();

// Listas curtas
$listar = function ($condicao) use ($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT a.id, a.titulo, a.atualizado_em, a.favorita, c.nome AS categoria_nome, c.icone, c.cor
        FROM anotacoes a JOIN categorias c ON c.id = a.categoria_id
        WHERE a.usuario_id = ? AND a.excluida_em IS NULL AND $condicao
        ORDER BY a.atualizado_em DESC, a.id DESC LIMIT 6");
    $stmt->execute([$uid]);
    return $stmt->fetchAll();
};
$recentes  = $listar('a.arquivada = 0');
$favoritas = $listar('a.favorita = 1');
$etiquetas = etiquetasMaisUsadas($pdo, $uid, 15);
$categoriasAtivas = categoriasVisiveis($pdo, $uid, true);

$primeiroNome = explode(' ', $usuario['nome'])[0];
$tituloPagina = 'Meu espaço';
include 'includes/header.php';

// Item de lista reutilizado em "Recentes" e "Favoritas"
$itemLista = function ($a) { ?>
    <a href="ver.php?id=<?= $a['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
        <i class="bi <?= e($a['icone']) ?> text-<?= e($a['cor']) ?> fs-5" aria-hidden="true"></i>
        <span class="flex-grow-1 text-truncate">
            <?= e($a['titulo']) ?>
            <small class="d-block text-muted"><?= e($a['categoria_nome']) ?> · <?= tempoRelativo($a['atualizado_em']) ?></small>
        </span>
        <?php if ($a['favorita']): ?><i class="bi bi-star-fill text-warning" title="Favorita"></i><?php endif; ?>
    </a>
<?php };
?>
<div class="container py-4">

    <div class="mb-3">
        <h1 class="h3 fw-bold mb-1">Meu espaço</h1>
        <p class="text-muted mb-0">Olá, <?= e($primeiroNome) ?>! Anote rápido, encontre depois.</p>
    </div>

    <!-- Busca geral (lupa) -->
    <form action="anotacoes.php" role="search" class="busca-grande mb-4">
        <div class="input-group input-group-lg shadow-sm">
            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="search" name="q" class="form-control" aria-label="Buscar anotações"
                   placeholder="Buscar: livro, receita, Romanos…">
            <button class="btn btn-primary px-4" type="submit">Buscar</button>
        </div>
    </form>

    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Captura rápida -->
            <div class="card border-warning shadow-sm mb-4">
                <div class="card-body">
                    <form method="post" action="acoes.php">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="captura_rapida">
                        <label for="captura" class="form-label fw-semibold">
                            <i class="bi bi-lightning-charge text-warning"></i> Teve uma ideia? Anote agora e organize depois.
                        </label>
                        <textarea id="captura" name="texto" rows="2" class="form-control mb-2" data-ctrl-enter
                                  placeholder="A primeira linha vira o título…" required></textarea>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <label for="captura-categoria" class="small text-muted">Guardar em</label>
                            <select id="captura-categoria" name="categoria_id" class="form-select form-select-sm w-auto">
                                <?php foreach ($categoriasAtivas as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $c['id'] == 1 ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-warning btn-sm ms-auto" type="submit">
                                <i class="bi bi-check-lg"></i> Guardar
                            </button>
                        </div>
                        <small class="text-muted d-none d-md-block mt-1"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> também guarda.</small>
                    </form>
                </div>
            </div>

            <?php if (!$totais['ativas'] && !$totais['arquivadas']): ?>
                <!-- Primeiro acesso -->
                <div class="card border-primary shadow-sm">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-journal-plus display-5 text-primary"></i>
                        <h2 class="h5 mt-2">Seu espaço está vazio por enquanto</h2>
                        <p class="text-muted">Escolha o tipo da sua primeira anotação:</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <?php foreach ($categoriasAtivas as $c): ?>
                                <a class="btn btn-outline-<?= e($c['cor']) ?>" href="anotacao_form.php?categoria=<?= $c['id'] ?>">
                                    <i class="bi <?= e($c['icone']) ?>"></i> <?= e($c['nome']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h2 class="h6 mb-0"><i class="bi bi-clock-history"></i> Recentes</h2>
                                <a href="anotacoes.php?ordem=atualizadas" class="small">Ver todas</a>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentes as $a) $itemLista($a); ?>
                                <?php if (!$recentes): ?><p class="text-muted small p-3 mb-0">Nada recente.</p><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h2 class="h6 mb-0"><i class="bi bi-star"></i> Favoritas</h2>
                                <a href="anotacoes.php?favoritas=1" class="small">Ver todas</a>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($favoritas as $a) $itemLista($a); ?>
                                <?php if (!$favoritas): ?>
                                    <p class="text-muted small p-3 mb-0">Use a <i class="bi bi-star"></i> nas anotações que você consulta sempre.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <!-- Resumo -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="contador-grande"><?= $totais['ativas'] ?></span>
                        <span class="text-muted">anotação(ões) ativa(s)</span>
                    </div>
                    <?php foreach ($porCategoria as $c): ?>
                        <a href="anotacoes.php?categoria=<?= $c['id'] ?>" class="d-flex justify-content-between align-items-center text-decoration-none text-body py-1">
                            <span><i class="bi <?= e($c['icone']) ?> text-<?= e($c['cor']) ?>" aria-hidden="true"></i> <?= e($c['nome']) ?></span>
                            <span class="badge text-bg-light border"><?= $c['total'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Acessos rápidos -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white"><h2 class="h6 mb-0">Acessos rápidos</h2></div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action" href="anotacoes.php"><i class="bi bi-collection"></i> Todas as anotações</a>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="anotacoes.php?favoritas=1">
                        <span><i class="bi bi-star"></i> Favoritas</span><span class="badge text-bg-light border"><?= $totais['favoritas'] ?></span></a>
                    <a class="list-group-item list-group-item-action" href="categorias.php"><i class="bi bi-tags"></i> Categorias</a>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="anotacoes.php?situacao=arquivadas">
                        <span><i class="bi bi-archive"></i> Arquivadas</span><span class="badge text-bg-light border"><?= $totais['arquivadas'] ?></span></a>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="anotacoes.php?situacao=lixeira">
                        <span><i class="bi bi-trash"></i> Lixeira</span><span class="badge text-bg-light border"><?= $totais['lixeira'] ?></span></a>
                </div>
            </div>

            <?php if ($etiquetas): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h2 class="h6 mb-0"><i class="bi bi-hash"></i> Etiquetas mais usadas</h2></div>
                <div class="card-body">
                    <?php foreach ($etiquetas as $t): ?>
                        <a class="badge etiqueta mb-1" href="<?= e(urlCom('anotacoes.php', ['etiqueta' => $t['nome']])) ?>">
                            #<?= e($t['nome']) ?> <span class="text-muted fw-normal"><?= $t['total'] ?></span></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
// ===== Biblioteca: busca, filtros, ordenação e paginação =====
require_once 'auth.php';
$usuario = exigirLogin($pdo);
$uid = $usuario['id'];
$categorias = categoriasVisiveis($pdo, $uid);

const POR_PAGINA = 12;
$SITUACOES = ['ativas' => 'Ativas', 'todas' => 'Ativas e arquivadas', 'arquivadas' => 'Arquivadas', 'lixeira' => 'Lixeira'];
$ORDENS = [
    'relevancia'  => ['Relevância (na busca)', 'relevancia DESC, a.atualizado_em DESC'],
    'recentes'    => ['Mais recentes', 'a.criado_em DESC, a.id DESC'],
    'atualizadas' => ['Últimas atualizadas', 'a.atualizado_em DESC, a.id DESC'],
    'antigas'     => ['Mais antigas', 'a.criado_em ASC, a.id ASC'],
    'titulo'      => ['Título (A-Z)', 'a.titulo ASC'],
];
$CAMPOS_DATA = ['criado_em' => 'Criação', 'atualizado_em' => 'Atualização', 'data_registro' => 'Data do registro'];

// ---------- Filtros vindos da URL (sempre validados) ----------
$f = [
    'q'          => trim($_GET['q'] ?? ''),
    'categoria'  => (int) ($_GET['categoria'] ?? 0),
    'etiqueta'   => trim($_GET['etiqueta'] ?? ''),
    'favoritas'  => empty($_GET['favoritas']) ? 0 : 1,
    'situacao'   => $_GET['situacao'] ?? 'ativas',
    'campo_data' => $_GET['campo_data'] ?? 'criado_em',
    'de'         => $_GET['de'] ?? '',
    'ate'        => $_GET['ate'] ?? '',
    'ordem'      => $_GET['ordem'] ?? '',
];
// Com busca, o padrão é mostrar primeiro os resultados mais relevantes
$ordemPadrao = trim($_GET['q'] ?? '') !== '' ? 'relevancia' : 'recentes';
if ($f['ordem'] === '') $f['ordem'] = $ordemPadrao;
if (!isset($SITUACOES[$f['situacao']]))     $f['situacao'] = 'ativas';
if (!isset($categorias[$f['categoria']]))   $f['categoria'] = 0;
if (!isset($CAMPOS_DATA[$f['campo_data']])) $f['campo_data'] = 'criado_em';
if (!isset($ORDENS[$f['ordem']]))           $f['ordem'] = $ordemPadrao;
if ($f['ordem'] === 'relevancia' && trim($f['q']) === '') $f['ordem'] = 'recentes';
if (!dataValida($f['de']))                  $f['de'] = '';
if (!dataValida($f['ate']))                 $f['ate'] = '';

// Modo de exibição (cards ou lista) fica lembrado num cookie
$modo = $_GET['modo'] ?? ($_COOKIE['banco_ideias_modo'] ?? 'cards');
$modo = $modo === 'lista' ? 'lista' : 'cards';
if (isset($_GET['modo'])) {
    setcookie('banco_ideias_modo', $modo, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
}

// Parâmetros "limpos" para montar links sem perder os filtros
$params = [
    'q' => $f['q'], 'categoria' => $f['categoria'], 'etiqueta' => $f['etiqueta'], 'favoritas' => $f['favoritas'],
    'situacao' => $f['situacao'] === 'ativas' ? '' : $f['situacao'],
    'campo_data' => ($f['de'] || $f['ate']) && $f['campo_data'] !== 'criado_em' ? $f['campo_data'] : '',
    'de' => $f['de'], 'ate' => $f['ate'],
    'ordem' => $f['ordem'] === $ordemPadrao ? '' : $f['ordem'],
];

// ---------- Monta a consulta ----------
$where = ['a.usuario_id = ?'];
$valores = [$uid];

$where[] = [
    'ativas'     => 'a.excluida_em IS NULL AND a.arquivada = 0',
    'todas'      => 'a.excluida_em IS NULL',
    'arquivadas' => 'a.excluida_em IS NULL AND a.arquivada = 1',
    'lixeira'    => 'a.excluida_em IS NOT NULL',
][$f['situacao']];

if ($f['categoria']) {
    $where[] = 'a.categoria_id = ?';
    $valores[] = $f['categoria'];
}
if ($f['etiqueta'] !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM anotacao_etiqueta ae JOIN etiquetas t ON t.id = ae.etiqueta_id
                        WHERE ae.anotacao_id = a.id AND t.nome = ?)';
    $valores[] = $f['etiqueta'];
}
if ($f['favoritas']) {
    $where[] = 'a.favorita = 1';
}
if ($f['de']) {
    $where[] = "DATE(a.{$f['campo_data']}) >= ?";
    $valores[] = $f['de'];
}
if ($f['ate']) {
    $where[] = "DATE(a.{$f['campo_data']}) <= ?";
    $valores[] = $f['ate'];
}

// Busca: cada palavra precisa aparecer em algum lugar (título, conteúdo,
// referência, categoria ou etiqueta). O MySQL ignora acentos e maiúsculas.
$termos = termosBusca($f['q']);
// Pontuação de relevância: título e etiqueta exata valem mais que o meio do texto
$pontos = [];
$valoresPontos = [];
foreach ($termos as $termo) {
    $like = '%' . addcslashes($termo, '%_\\') . '%';
    $pontos[] = '(a.titulo LIKE ?) * 5 + (a.referencia LIKE ?) * 3 + (c.nome LIKE ?) * 2 + (a.conteudo LIKE ?)
                 + EXISTS (SELECT 1 FROM anotacao_etiqueta ae JOIN etiquetas t ON t.id = ae.etiqueta_id
                           WHERE ae.anotacao_id = a.id AND t.nome = ?) * 4';
    array_push($valoresPontos, $like, $like, $like, $like, $termo);
    $where[] = '(a.titulo LIKE ? OR a.conteudo LIKE ? OR a.referencia LIKE ? OR c.nome LIKE ?
                 OR EXISTS (SELECT 1 FROM anotacao_etiqueta ae JOIN etiquetas t ON t.id = ae.etiqueta_id
                            WHERE ae.anotacao_id = a.id AND t.nome LIKE ?))';
    array_push($valores, $like, $like, $like, $like, $like);
}

$sqlBase = 'FROM anotacoes a JOIN categorias c ON c.id = a.categoria_id WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) $sqlBase");
$stmt->execute($valores);
$total = (int) $stmt->fetchColumn();

$totalPaginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $totalPaginas);
$offset = ($pagina - 1) * POR_PAGINA;

$sqlPontos = $pontos ? implode(' + ', $pontos) : '0';
$stmt = $pdo->prepare("SELECT a.*, c.nome AS categoria_nome, c.icone AS categoria_icone, c.cor AS categoria_cor, c.usa_projeto,
                       ($sqlPontos) AS relevancia
                       $sqlBase ORDER BY {$ORDENS[$f['ordem']][1]} LIMIT " . POR_PAGINA . " OFFSET $offset");
$stmt->execute([...$valoresPontos, ...$valores]);
$anotacoes = $stmt->fetchAll();
$etiquetasPorAnotacao = etiquetasDasAnotacoes($pdo, array_column($anotacoes, 'id'));

// Contagem por categoria (pílulas do topo), respeitando a situação escolhida
$stmt = $pdo->prepare('SELECT categoria_id, COUNT(*) FROM anotacoes a WHERE usuario_id = ? AND '
    . ['ativas' => 'excluida_em IS NULL AND arquivada = 0', 'todas' => 'excluida_em IS NULL',
       'arquivadas' => 'excluida_em IS NULL AND arquivada = 1', 'lixeira' => 'excluida_em IS NOT NULL'][$f['situacao']]
    . ' GROUP BY categoria_id');
$stmt->execute([$uid]);
$contagemCategoria = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$todasEtiquetas = etiquetasMaisUsadas($pdo, $uid, 200);

// ---------- Título e filtros ativos ----------
if ($f['situacao'] === 'lixeira')        $tituloPagina = 'Lixeira';
elseif ($f['situacao'] === 'arquivadas') $tituloPagina = 'Arquivadas';
elseif ($f['favoritas'])                 $tituloPagina = 'Favoritas';
else                                     $tituloPagina = 'Todas as anotações';

$filtrosAtivos = []; // [rótulo, link que remove o filtro]
$sem = fn($chaves) => urlCom('anotacoes.php', array_merge($params, array_fill_keys((array) $chaves, '')));
if ($f['q'] !== '')        $filtrosAtivos[] = ['Busca: “' . $f['q'] . '”', $sem('q')];
if ($f['categoria'])       $filtrosAtivos[] = ['Categoria: ' . $categorias[$f['categoria']]['nome'], $sem('categoria')];
if ($f['etiqueta'] !== '') $filtrosAtivos[] = ['Etiqueta: #' . $f['etiqueta'], $sem('etiqueta')];
if ($f['favoritas'])       $filtrosAtivos[] = ['Somente favoritas', $sem('favoritas')];
if ($f['situacao'] !== 'ativas') $filtrosAtivos[] = ['Mostrando: ' . $SITUACOES[$f['situacao']], $sem('situacao')];
if ($f['de'] || $f['ate']) {
    $periodo = $CAMPOS_DATA[$f['campo_data']] . ': ' . ($f['de'] ? 'de ' . dataBr($f['de']) . ' ' : '') . ($f['ate'] ? 'até ' . dataBr($f['ate']) : '');
    $filtrosAtivos[] = [$periodo, $sem(['de', 'ate', 'campo_data'])];
}
$painelAberto = $f['categoria'] || $f['etiqueta'] !== '' || $f['favoritas'] || $f['de'] || $f['ate']
             || $f['situacao'] !== 'ativas' || $f['ordem'] !== $ordemPadrao;

include 'includes/header.php';
?>
<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-0">
                <?php if ($f['situacao'] === 'lixeira'): ?><i class="bi bi-trash"></i>
                <?php elseif ($f['situacao'] === 'arquivadas'): ?><i class="bi bi-archive"></i>
                <?php elseif ($f['favoritas']): ?><i class="bi bi-star-fill text-warning"></i><?php endif; ?>
                <?= e($tituloPagina) ?>
            </h1>
            <p class="text-muted mb-0" role="status">
                <?php if ($termos): ?>
                    <?= $total ?> resultado(s) para “<?= e($f['q']) ?>”
                <?php else: ?>
                    <?= $total ?> anotação(ões)
                <?php endif; ?>
            </p>
        </div>
        <div class="btn-group" role="group" aria-label="Modo de exibição">
            <a href="<?= e(urlCom('anotacoes.php', array_merge($params, ['modo' => 'cards', 'pagina' => $pagina > 1 ? $pagina : '']))) ?>"
               class="btn btn-sm <?= $modo === 'cards' ? 'btn-secondary' : 'btn-outline-secondary' ?>"><i class="bi bi-grid-3x2-gap"></i> Cartões</a>
            <a href="<?= e(urlCom('anotacoes.php', array_merge($params, ['modo' => 'lista', 'pagina' => $pagina > 1 ? $pagina : '']))) ?>"
               class="btn btn-sm <?= $modo === 'lista' ? 'btn-secondary' : 'btn-outline-secondary' ?>"><i class="bi bi-list-ul"></i> Lista</a>
        </div>
    </div>

    <!-- Busca + filtros (um único formulário GET) -->
    <form action="anotacoes.php" role="search" class="mb-3">
        <div class="input-group input-group-lg shadow-sm busca-grande mb-2">
            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="search" name="q" class="form-control" value="<?= e($f['q']) ?>" aria-label="Buscar anotações"
                   placeholder="Buscar: livro, receita, Romanos…" <?= $f['q'] === '' && !$painelAberto ? 'autofocus' : '' ?>>
            <button class="btn btn-primary px-4" type="submit">Buscar</button>
        </div>

        <button class="btn btn-link btn-sm px-0" type="button" data-bs-toggle="collapse" data-bs-target="#painel-filtros"
                aria-expanded="<?= $painelAberto ? 'true' : 'false' ?>" aria-controls="painel-filtros">
            <i class="bi bi-sliders"></i> Filtros e ordenação
        </button>

        <div class="collapse <?= $painelAberto ? 'show' : '' ?>" id="painel-filtros">
            <div class="card card-body shadow-sm mt-2">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="f-categoria">Categoria</label>
                        <select class="form-select form-select-sm" id="f-categoria" name="categoria">
                            <option value="">Todas</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $f['categoria'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="f-etiqueta">Etiqueta</label>
                        <select class="form-select form-select-sm" id="f-etiqueta" name="etiqueta">
                            <option value="">Todas</option>
                            <?php foreach ($todasEtiquetas as $t): ?>
                                <option value="<?= e($t['nome']) ?>" <?= mb_strtolower($f['etiqueta']) === $t['nome'] ? 'selected' : '' ?>>#<?= e($t['nome']) ?> (<?= $t['total'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="f-situacao">Mostrar</label>
                        <select class="form-select form-select-sm" id="f-situacao" name="situacao">
                            <?php foreach ($SITUACOES as $valor => $rotulo): ?>
                                <option value="<?= $valor ?>" <?= $f['situacao'] === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="f-ordem">Ordenar por</label>
                        <select class="form-select form-select-sm" id="f-ordem" name="ordem">
                            <option value="">Automática (relevância ao buscar, senão recentes)</option>
                            <?php foreach ($ORDENS as $valor => [$rotulo]):
                                if ($valor === 'relevancia') continue; ?>
                                <option value="<?= $valor ?>" <?= $f['ordem'] === $valor && $valor !== $ordemPadrao ? 'selected' : '' ?>><?= $rotulo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="f-campo-data">Período por data de</label>
                        <select class="form-select form-select-sm" id="f-campo-data" name="campo_data">
                            <?php foreach ($CAMPOS_DATA as $valor => $rotulo): ?>
                                <option value="<?= $valor ?>" <?= $f['campo_data'] === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label small" for="f-de">De</label>
                        <input type="date" class="form-control form-control-sm" id="f-de" name="de" value="<?= e($f['de']) ?>">
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label small" for="f-ate">Até</label>
                        <input type="date" class="form-control form-control-sm" id="f-ate" name="ate" value="<?= e($f['ate']) ?>">
                    </div>
                    <div class="col-sm-6 col-lg-3 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="f-favoritas" name="favoritas" value="1" <?= $f['favoritas'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="f-favoritas"><i class="bi bi-star-fill text-warning"></i> Somente favoritas</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Aplicar filtros</button>
                    <a class="btn btn-outline-secondary btn-sm" href="anotacoes.php">Limpar filtros</a>
                </div>
            </div>
        </div>
    </form>

    <!-- Atalhos por categoria -->
    <nav class="d-flex gap-2 faixa-categorias mb-3" aria-label="Filtrar por categoria">
        <a href="<?= e(urlCom('anotacoes.php', array_merge($params, ['categoria' => '']))) ?>"
           class="btn btn-sm rounded-pill <?= !$f['categoria'] ? 'btn-dark' : 'btn-outline-dark' ?>">Todas</a>
        <?php foreach ($categorias as $c):
            $qtd = (int) ($contagemCategoria[$c['id']] ?? 0);
            if (!$qtd && !$c['ativa'] && $f['categoria'] != $c['id']) continue; ?>
            <a href="<?= e(urlCom('anotacoes.php', array_merge($params, ['categoria' => $c['id']]))) ?>"
               class="btn btn-sm rounded-pill <?= $f['categoria'] == $c['id'] ? 'btn-' . e($c['cor']) : 'btn-outline-' . e($c['cor']) ?>">
                <i class="bi <?= e($c['icone']) ?>" aria-hidden="true"></i> <?= e($c['nome']) ?>
                <span class="badge text-bg-light ms-1"><?= $qtd ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($filtrosAtivos): ?>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3" aria-label="Filtros ativos">
            <span class="small text-muted">Filtros ativos:</span>
            <?php foreach ($filtrosAtivos as [$rotulo, $link]): ?>
                <a class="badge rounded-pill text-bg-light border text-decoration-none fw-normal" href="<?= e($link) ?>" title="Remover este filtro">
                    <?= e($rotulo) ?> <i class="bi bi-x-lg ms-1" aria-hidden="true"></i><span class="visually-hidden">(remover)</span>
                </a>
            <?php endforeach; ?>
            <a class="small" href="anotacoes.php">Limpar tudo</a>
        </div>
    <?php endif; ?>

    <?php if ($f['situacao'] === 'lixeira' && $total): ?>
        <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2">
            <i class="bi bi-info-circle"></i>
            <span class="me-auto">Anotações na lixeira podem ser restauradas. Só somem quando você excluir de vez.</span>
            <button type="button" class="btn btn-sm btn-outline-danger js-acao" data-acao="esvaziar_lixeira" data-id="0"
                    data-confirmar="Todas as anotações da lixeira serão apagadas para sempre. Essa ação não pode ser desfeita."
                    data-confirmar-botao="Esvaziar lixeira"><i class="bi bi-trash3"></i> Esvaziar lixeira</button>
        </div>
    <?php endif; ?>

    <?php if (!$anotacoes): ?>
        <div class="text-center text-muted py-5">
            <?php if ($termos): ?>
                <i class="bi bi-search display-4"></i>
                <p class="mt-3 mb-1 fs-5">Nenhuma anotação encontrada para essa pesquisa.</p>
                <p class="small">Tente menos palavras ou outro termo<?php if ($f['situacao'] === 'ativas'): ?>, ou
                    <a href="<?= e(urlCom('anotacoes.php', array_merge($params, ['situacao' => 'todas']))) ?>">busque também nas arquivadas</a><?php endif; ?>.</p>
            <?php elseif ($f['situacao'] === 'lixeira'): ?>
                <i class="bi bi-trash display-4"></i><p class="mt-3">A lixeira está vazia.</p>
            <?php elseif ($filtrosAtivos): ?>
                <i class="bi bi-funnel display-4"></i>
                <p class="mt-3">Nenhuma anotação com esses filtros. <a href="anotacoes.php">Limpar filtros</a></p>
            <?php else: ?>
                <i class="bi bi-journal-plus display-4"></i>
                <p class="mt-3">Você ainda não tem anotações.</p>
                <a href="anotacao_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Criar a primeira</a>
            <?php endif; ?>
        </div>

    <?php elseif ($modo === 'cards'): ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            <?php foreach ($anotacoes as $a): $tags = $etiquetasPorAnotacao[$a['id']]; ?>
            <div class="col">
                <article class="card card-anotacao h-100 shadow-sm border-<?= e($a['categoria_cor']) ?>">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <?= badgeCategoria($a['categoria_nome'], $a['categoria_icone'], $a['categoria_cor']) ?>
                            <span class="d-flex gap-1">
                                <?php if ($a['arquivada'] && !$a['excluida_em']): ?><span class="badge text-bg-light border"><i class="bi bi-archive"></i> Arquivada</span><?php endif; ?>
                                <?php if ($a['favorita']): ?><i class="bi bi-star-fill text-warning" title="Favorita"></i><span class="visually-hidden">Favorita</span><?php endif; ?>
                            </span>
                        </div>
                        <h2 class="h6 card-title mb-1">
                            <a class="text-body text-decoration-none" href="ver.php?id=<?= $a['id'] ?>"><?= destacar($a['titulo'], $termos) ?></a>
                        </h2>
                        <?php if ($a['referencia']): ?>
                            <div class="small text-muted mb-1 text-truncate"><i class="bi bi-bookmark" aria-hidden="true"></i> <?= destacar($a['referencia'], $termos) ?></div>
                        <?php endif; ?>
                        <?php if ($a['usa_projeto']): ?><div class="mb-1"><?= badgesProjeto($a) ?></div><?php endif; ?>
                        <p class="card-text small text-secondary trecho mb-2"><?= trechoComDestaque($a['conteudo'], $termos) ?></p>
                        <?php if ($tags): ?><div class="mt-auto"><?= linksEtiquetas($tags, $termos) ?></div><?php endif; ?>
                    </div>
                    <div class="card-footer bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <small class="text-muted" title="Atualizada em <?= dataBr($a['atualizado_em'], true) ?>">
                            <?php if ($a['excluida_em']): ?>
                                <i class="bi bi-trash"></i> na lixeira desde <?= dataBr($a['excluida_em']) ?>
                            <?php else: ?>
                                <i class="bi bi-clock-history"></i> <?= tempoRelativo($a['atualizado_em']) ?>
                            <?php endif; ?>
                        </small>
                        <?= botoesAcoes($a) ?>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php foreach ($anotacoes as $a): $tags = $etiquetasPorAnotacao[$a['id']]; ?>
            <div class="list-group-item item-lista faixa-<?= e($a['categoria_cor']) ?> d-flex flex-column flex-md-row gap-2 align-items-md-center">
                <div class="flex-grow-1 min-w-0" style="min-width:0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <?php if ($a['favorita']): ?><i class="bi bi-star-fill text-warning" title="Favorita"></i><?php endif; ?>
                        <a class="fw-semibold text-body text-decoration-none" href="ver.php?id=<?= $a['id'] ?>"><?= destacar($a['titulo'], $termos) ?></a>
                        <?= badgeCategoria($a['categoria_nome'], $a['categoria_icone'], $a['categoria_cor'], 'fw-normal') ?>
                        <?php if ($a['usa_projeto']) echo badgesProjeto($a); ?>
                        <?php if ($a['arquivada'] && !$a['excluida_em']): ?><span class="badge text-bg-light border">Arquivada</span><?php endif; ?>
                    </div>
                    <div class="small text-secondary trecho trecho-1"><?= trechoComDestaque($a['conteudo'], $termos, 140) ?></div>
                    <div class="small text-muted">
                        <?= $a['excluida_em'] ? 'na lixeira desde ' . dataBr($a['excluida_em']) : tempoRelativo($a['atualizado_em']) ?>
                        <?php if ($tags): ?> · <?= linksEtiquetas($tags, $termos) ?><?php endif; ?>
                    </div>
                </div>
                <div class="flex-shrink-0"><?= botoesAcoes($a, false) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="mt-4"><?= paginacao($pagina, $totalPaginas, 'anotacoes.php', $params) ?></div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
// ===== CREATE e UPDATE de anotações =====
// Sem ?id -> nova anotação | Com ?id -> edição
require_once 'auth.php';
$usuario = exigirLogin($pdo);
$uid = $usuario['id'];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$editando = $id > 0;
$categorias = categoriasVisiveis($pdo, $uid);

$a = [
    'titulo' => '', 'categoria_id' => 0, 'conteudo' => '', 'referencia' => '', 'dificuldade' => '',
    'estagio' => 'Rascunho', 'favorita' => 0, 'data_registro' => date('Y-m-d'), 'etiquetas' => '',
];
$categoriaOriginal = 0;

if ($editando) {
    $stmt = $pdo->prepare('SELECT * FROM anotacoes WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $uid]);
    $registro = $stmt->fetch();
    if (!$registro) {
        flash('danger', 'Anotação não encontrada.');
        redirecionar('anotacoes.php');
    }
    $a = array_merge($a, $registro);
    $a['referencia']  = (string) $a['referencia'];
    $a['dificuldade'] = (string) $a['dificuldade'];
    $a['estagio']     = $a['estagio'] ?: 'Rascunho';
    $a['etiquetas']   = implode(', ', etiquetasDasAnotacoes($pdo, [$id])[$id]);
    $categoriaOriginal = (int) $registro['categoria_id'];
} else {
    $pre = (int) ($_GET['categoria'] ?? 0);
    if (isset($categorias[$pre]) && $categorias[$pre]['ativa']) {
        $a['categoria_id'] = $pre;
    }
}

$erros = []; // campo => mensagem (aparece embaixo do campo)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $a['titulo']        = trim($_POST['titulo'] ?? '');
    $a['categoria_id']  = (int) ($_POST['categoria_id'] ?? 0);
    $a['conteudo']      = trim($_POST['conteudo'] ?? '');
    $a['referencia']    = trim($_POST['referencia'] ?? '');
    $a['dificuldade']   = $_POST['dificuldade'] ?? '';
    $a['estagio']       = $_POST['estagio'] ?? 'Rascunho';
    $a['favorita']      = empty($_POST['favorita']) ? 0 : 1;
    $a['data_registro'] = $_POST['data_registro'] ?? '';
    $a['etiquetas']     = $_POST['etiquetas'] ?? '';

    if ($a['titulo'] === '') {
        $erros['titulo'] = 'Dê um título para a anotação.';
    } elseif (mb_strlen($a['titulo']) > 150) {
        $erros['titulo'] = 'O título pode ter no máximo 150 caracteres.';
    }

    $cat = $categorias[$a['categoria_id']] ?? null;
    if (!$cat || (!$cat['ativa'] && $cat['id'] != $categoriaOriginal)) {
        $erros['categoria_id'] = 'Escolha uma categoria.';
    }

    if ($a['conteudo'] === '') {
        $erros['conteudo'] = 'Escreva o conteúdo da anotação.';
    }
    if (mb_strlen($a['referencia']) > 255) {
        $erros['referencia'] = 'A referência pode ter no máximo 255 caracteres.';
    }
    if (!dataValida($a['data_registro'])) {
        $erros['data_registro'] = 'Informe uma data válida.';
    }

    $ehProjeto = $cat && $cat['usa_projeto'];
    if ($ehProjeto) {
        if (!in_array($a['estagio'], ESTAGIOS, true)) {
            $erros['estagio'] = 'Escolha um estágio.';
        }
        if ($a['dificuldade'] !== '' && !in_array($a['dificuldade'], DIFICULDADES, true)) {
            $erros['dificuldade'] = 'Escolha uma dificuldade válida.';
        }
    }

    $etiquetas = normalizarEtiquetas($a['etiquetas']);

    if (!$erros) {
        $dados = [
            $a['categoria_id'], $a['titulo'], $a['conteudo'], $a['referencia'] ?: null,
            $ehProjeto && $a['dificuldade'] ? $a['dificuldade'] : null,
            $ehProjeto ? $a['estagio'] : null,
            $a['favorita'], $a['data_registro'], agora(),
        ];

        $pdo->beginTransaction();
        if ($editando) {
            $pdo->prepare('UPDATE anotacoes SET categoria_id = ?, titulo = ?, conteudo = ?, referencia = ?, dificuldade = ?,
                           estagio = ?, favorita = ?, data_registro = ?, atualizado_em = ?
                           WHERE id = ? AND usuario_id = ?')
                ->execute([...$dados, $id, $uid]);
            $mensagem = 'Alterações atualizadas.';
        } else {
            $pdo->prepare('INSERT INTO anotacoes (categoria_id, titulo, conteudo, referencia, dificuldade, estagio,
                           favorita, data_registro, atualizado_em, criado_em, usuario_id)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([...$dados, agora(), $uid]);
            $id = (int) $pdo->lastInsertId();
            $mensagem = 'Anotação salva com sucesso.';
        }
        salvarEtiquetas($pdo, $uid, $id, $etiquetas);
        $pdo->commit();

        flash('success', $mensagem);
        redirecionar('ver.php?id=' . $id . '&salvo=' . ($editando ? 'edicao' : 'nova'));
    }
}

$sugestoes = etiquetasMaisUsadas($pdo, $uid, 15);
$etiquetasAtuais = array_map('mb_strtolower', array_map('trim', explode(',', $a['etiquetas'])));

$invalido = fn($campo) => isset($erros[$campo]) ? ' is-invalid' : '';
$mensagemErro = fn($campo) => isset($erros[$campo]) ? '<div class="invalid-feedback d-block">' . e($erros[$campo]) . '</div>' : '';

$tituloPagina = $editando ? 'Editar anotação' : 'Nova anotação';
include 'includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="Você está em">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="inicio.php">Início</a></li>
            <li class="breadcrumb-item"><a href="anotacoes.php">Anotações</a></li>
            <?php if ($editando): ?>
                <li class="breadcrumb-item"><a href="ver.php?id=<?= $id ?>"><?= e(mb_strimwidth($registro['titulo'], 0, 40, '…')) ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= $tituloPagina ?></li>
        </ol>
    </nav>

    <h1 class="h3 fw-bold mb-3"><?= $tituloPagina ?></h1>

    <?php if ($erros): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-circle"></i> Confira os campos marcados em vermelho. Seu texto não foi perdido.
        </div>
    <?php endif; ?>

    <div id="aviso-rascunho" class="alert alert-info d-none d-flex flex-wrap align-items-center gap-2" role="alert">
        <i class="bi bi-life-preserver"></i>
        <span class="me-auto">Encontramos um texto desta anotação que não chegou a ser salvo.</span>
        <button type="button" class="btn btn-sm btn-primary" data-rascunho="recuperar">Recuperar texto</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-rascunho="descartar">Descartar</button>
    </div>

    <form id="form-anotacao" method="post" action="anotacao_form.php<?= $editando ? '?id=' . $id : '' ?>"
          data-chave="<?= $editando ? $id : 'nova' ?>">
        <?= campoCsrf() ?>
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-4">
            <!-- Escrita -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-<?= $editando ? 'primary' : 'success' ?>">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="titulo">Título <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="text" class="form-control form-control-lg<?= $invalido('titulo') ?>" id="titulo" name="titulo"
                                   maxlength="150" value="<?= e($a['titulo']) ?>" placeholder="Um nome curto para encontrar depois" required
                                   <?= !$editando ? 'autofocus' : '' ?>>
                            <?= $mensagemErro('titulo') ?>
                        </div>

                        <label class="form-label fw-semibold" for="conteudo">Conteúdo <span class="text-danger" aria-hidden="true">*</span></label>
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="aba-escrever" data-bs-toggle="tab" data-bs-target="#painel-escrever"
                                        type="button" role="tab" aria-controls="painel-escrever" aria-selected="true"><i class="bi bi-pencil"></i> Escrever</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="aba-visualizar" data-bs-toggle="tab" data-bs-target="#painel-visualizar"
                                        type="button" role="tab" aria-controls="painel-visualizar" aria-selected="false"><i class="bi bi-eye"></i> Visualizar</button>
                            </li>
                        </ul>
                        <div class="tab-content border border-top-0 rounded-bottom p-2 bg-white">
                            <div class="tab-pane fade show active" id="painel-escrever" role="tabpanel" aria-labelledby="aba-escrever">
                                <div class="btn-toolbar gap-1 mb-2" role="toolbar" aria-label="Formatação">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-secondary" data-formato="negrito" title="Negrito (Ctrl+B)"><i class="bi bi-type-bold"></i><span class="visually-hidden">Negrito</span></button>
                                        <button type="button" class="btn btn-outline-secondary" data-formato="italico" title="Itálico (Ctrl+I)"><i class="bi bi-type-italic"></i><span class="visually-hidden">Itálico</span></button>
                                        <button type="button" class="btn btn-outline-secondary" data-formato="titulo" title="Subtítulo"><i class="bi bi-type-h2"></i><span class="visually-hidden">Subtítulo</span></button>
                                    </div>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-secondary" data-formato="lista" title="Lista"><i class="bi bi-list-ul"></i><span class="visually-hidden">Lista</span></button>
                                        <button type="button" class="btn btn-outline-secondary" data-formato="numerada" title="Lista numerada"><i class="bi bi-list-ol"></i><span class="visually-hidden">Lista numerada</span></button>
                                        <button type="button" class="btn btn-outline-secondary" data-formato="citacao" title="Citação"><i class="bi bi-quote"></i><span class="visually-hidden">Citação</span></button>
                                        <button type="button" class="btn btn-outline-secondary" data-formato="link" title="Link"><i class="bi bi-link-45deg"></i><span class="visually-hidden">Link</span></button>
                                    </div>
                                </div>
                                <textarea class="form-control border-0<?= $invalido('conteudo') ?>" id="conteudo" name="conteudo" rows="16" required
                                          aria-describedby="ajuda-conteudo"
                                          placeholder="Escreva à vontade: resumo, citações, aprendizados, perguntas…"><?= e($a['conteudo']) ?></textarea>
                                <?= $mensagemErro('conteudo') ?>
                            </div>
                            <div class="tab-pane fade" id="painel-visualizar" role="tabpanel" aria-labelledby="aba-visualizar">
                                <div id="preview" class="conteudo-anotacao preview-anotacao p-2"></div>
                            </div>
                        </div>
                        <div id="ajuda-conteudo" class="form-text">
                            Formatação: <code>**negrito**</code> · <code>*itálico*</code> · <code>## subtítulo</code> ·
                            <code>- lista</code> · <code>&gt; citação</code> · <code>[texto](https://link)</code>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Organização -->
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white"><h2 class="h6 mb-0"><i class="bi bi-folder2-open"></i> Organização</h2></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="categoria_id">Categoria <span class="text-danger" aria-hidden="true">*</span></label>
                            <select class="form-select<?= $invalido('categoria_id') ?>" id="categoria_id" name="categoria_id" required>
                                <option value="">Escolha…</option>
                                <?php foreach ($categorias as $c):
                                    if (!$c['ativa'] && $c['id'] != $categoriaOriginal) continue; ?>
                                    <option value="<?= $c['id'] ?>" data-projeto="<?= (int) $c['usa_projeto'] ?>" data-dica="<?= e($c['dica_referencia']) ?>"
                                        <?= $a['categoria_id'] == $c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['nome']) ?><?= $c['ativa'] ? '' : ' (desativada)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $mensagemErro('categoria_id') ?>
                        </div>

                        <!-- Só para categorias de projeto -->
                        <div id="campos-projeto" class="d-none border rounded p-2 mb-3 bg-body-tertiary">
                            <div class="mb-2">
                                <label class="form-label small" for="estagio">Estágio</label>
                                <select class="form-select form-select-sm<?= $invalido('estagio') ?>" id="estagio" name="estagio">
                                    <?php foreach (ESTAGIOS as $est): ?>
                                        <option <?= $a['estagio'] === $est ? 'selected' : '' ?>><?= e($est) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= $mensagemErro('estagio') ?>
                            </div>
                            <fieldset>
                                <legend class="form-label small mb-1">Dificuldade</legend>
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <input type="radio" class="btn-check" name="dificuldade" id="dif-nenhuma" value="" <?= $a['dificuldade'] === '' ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-secondary" for="dif-nenhuma">—</label>
                                    <?php foreach (DIFICULDADES as $i => $dif): ?>
                                        <input type="radio" class="btn-check" name="dificuldade" id="dif-<?= $i ?>" value="<?= e($dif) ?>" <?= $a['dificuldade'] === $dif ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-<?= corDificuldade($dif) ?>" for="dif-<?= $i ?>"><?= e($dif) ?></label>
                                    <?php endforeach; ?>
                                </div>
                                <?= $mensagemErro('dificuldade') ?>
                            </fieldset>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="etiquetas">Etiquetas</label>
                            <input type="text" class="form-control" id="etiquetas" name="etiquetas" value="<?= e($a['etiquetas']) ?>"
                                   placeholder="produtividade, fé, ficção" aria-describedby="ajuda-etiquetas">
                            <div id="ajuda-etiquetas" class="form-text">Separe por vírgula. Assuntos que cruzam categorias.</div>
                            <?php if ($sugestoes): ?>
                                <div class="mt-1">
                                    <?php foreach ($sugestoes as $t): ?>
                                        <button type="button" class="badge etiqueta border-0 js-sugestao-etiqueta <?= in_array($t['nome'], $etiquetasAtuais, true) ? 'active' : '' ?>"
                                                data-etiqueta="<?= e($t['nome']) ?>">+ <?= e($t['nome']) ?></button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="referencia">Referência</label>
                            <input type="text" class="form-control<?= $invalido('referencia') ?>" id="referencia" name="referencia"
                                   maxlength="255" value="<?= e($a['referencia']) ?>">
                            <?= $mensagemErro('referencia') ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="data_registro">Data do registro</label>
                            <input type="date" class="form-control<?= $invalido('data_registro') ?>" id="data_registro" name="data_registro"
                                   value="<?= e($a['data_registro']) ?>" required>
                            <?= $mensagemErro('data_registro') ?>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="favorita" name="favorita" value="1" <?= $a['favorita'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="favorita"><i class="bi bi-star-fill text-warning"></i> Favorita</label>
                        </div>

                        <?php if ($editando): ?>
                            <hr>
                            <p class="small text-muted mb-0">
                                Criada em <?= dataBr($registro['criado_em'], true) ?><br>
                                Atualizada em <?= dataBr($registro['atualizado_em'], true) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-grid gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg"></i> <?= $editando ? 'Salvar alterações' : 'Salvar anotação' ?></button>
                    <a href="<?= $editando ? 'ver.php?id=' . $id : 'anotacoes.php' ?>" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>

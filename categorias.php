<?php
// ===== Categorias: padrão do sistema + personalizadas do usuário =====
require_once 'auth.php';
$usuario = exigirLogin($pdo);
$uid = $usuario['id'];

// Busca uma categoria do próprio usuário (as padrão não podem ser alteradas)
$minhaCategoria = function ($id) use ($pdo, $uid) {
    $stmt = $pdo->prepare('SELECT * FROM categorias WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $uid]);
    return $stmt->fetch();
};
$quantasAnotacoes = function ($id) use ($pdo, $uid) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM anotacoes WHERE categoria_id = ? AND usuario_id = ?');
    $stmt->execute([$id, $uid]);
    return (int) $stmt->fetchColumn();
};

$form = ['id' => 0, 'nome' => '', 'icone' => 'bi-tag', 'cor' => 'primary', 'dica_referencia' => '', 'usa_projeto' => 0];
$erros = [];

if (isset($_GET['editar']) && ($cat = $minhaCategoria((int) $_GET['editar']))) {
    $form = $cat;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($acao === 'salvar') {
        $form = [
            'id'              => $id,
            'nome'            => trim($_POST['nome'] ?? ''),
            'icone'           => $_POST['icone'] ?? '',
            'cor'             => $_POST['cor'] ?? '',
            'dica_referencia' => trim($_POST['dica_referencia'] ?? ''),
            'usa_projeto'     => empty($_POST['usa_projeto']) ? 0 : 1,
        ];
        if ($id && !$minhaCategoria($id)) {
            redirecionar('categorias.php');
        }
        if (mb_strlen($form['nome']) < 2 || mb_strlen($form['nome']) > 60) {
            $erros['nome'] = 'O nome precisa ter entre 2 e 60 caracteres.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM categorias WHERE (usuario_id IS NULL OR usuario_id = ?) AND nome = ? AND id <> ?');
            $stmt->execute([$uid, $form['nome'], $id]);
            if ($stmt->fetch()) {
                $erros['nome'] = 'Já existe uma categoria com esse nome.';
            }
        }
        if (!in_array($form['icone'], ICONES, true)) $erros['icone'] = 'Escolha um ícone.';
        if (!isset(CORES[$form['cor']]))           $erros['cor'] = 'Escolha uma cor.';
        if (mb_strlen($form['dica_referencia']) > 120) $erros['dica_referencia'] = 'Máximo de 120 caracteres.';

        if (!$erros) {
            $dados = [$form['nome'], $form['icone'], $form['cor'], $form['dica_referencia'] ?: null, $form['usa_projeto']];
            if ($id) {
                $pdo->prepare('UPDATE categorias SET nome = ?, icone = ?, cor = ?, dica_referencia = ?, usa_projeto = ?
                               WHERE id = ? AND usuario_id = ?')->execute([...$dados, $id, $uid]);
                flash('success', 'Categoria atualizada.');
            } else {
                $pdo->prepare('INSERT INTO categorias (nome, icone, cor, dica_referencia, usa_projeto, usuario_id)
                               VALUES (?, ?, ?, ?, ?, ?)')->execute([...$dados, $uid]);
                flash('success', 'Categoria criada.');
            }
            redirecionar('categorias.php');
        }
    }

    if ($acao === 'alternar' && ($cat = $minhaCategoria($id))) {
        $pdo->prepare('UPDATE categorias SET ativa = ? WHERE id = ? AND usuario_id = ?')->execute([$cat['ativa'] ? 0 : 1, $id, $uid]);
        flash('success', $cat['ativa']
            ? 'Categoria desativada. As anotações dela continuam salvas, mas ela não aparece mais para novas anotações.'
            : 'Categoria ativada.');
        redirecionar('categorias.php');
    }

    if ($acao === 'excluir' && ($cat = $minhaCategoria($id))) {
        $qtd = $quantasAnotacoes($id);
        if ($qtd) {
            flash('warning', "A categoria \"{$cat['nome']}\" ainda tem $qtd anotação(ões). Mova-as para outra categoria ou apenas desative-a.");
        } else {
            $pdo->prepare('DELETE FROM categorias WHERE id = ? AND usuario_id = ?')->execute([$id, $uid]);
            flash('secondary', 'Categoria excluída.');
        }
        redirecionar('categorias.php');
    }
}

$categorias = categoriasVisiveis($pdo, $uid);
$stmt = $pdo->prepare('SELECT categoria_id, COUNT(*) FROM anotacoes WHERE usuario_id = ? AND excluida_em IS NULL GROUP BY categoria_id');
$stmt->execute([$uid]);
$contagem = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$invalido = fn($campo) => isset($erros[$campo]) ? ' is-invalid' : '';
$mensagemErro = fn($campo) => isset($erros[$campo]) ? '<div class="invalid-feedback d-block">' . e($erros[$campo]) . '</div>' : '';

$tituloPagina = 'Categorias';
include 'includes/header.php';
?>
<div class="container py-4">
    <h1 class="h3 fw-bold">Categorias</h1>
    <p class="text-muted">As categorias padrão servem para todo mundo. Crie as suas para assuntos que não se encaixam nelas, como receitas ou viagens.</p>

    <div class="row g-4">
        <!-- Formulário -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-<?= $form['id'] ? 'primary' : 'success' ?>">
                <div class="card-header bg-white">
                    <h2 class="h6 mb-0"><?= $form['id'] ? '<i class="bi bi-pencil"></i> Editar categoria' : '<i class="bi bi-plus-lg"></i> Nova categoria' ?></h2>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="salvar">
                        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label" for="nome">Nome</label>
                            <input class="form-control<?= $invalido('nome') ?>" id="nome" name="nome" maxlength="60" required
                                   value="<?= e($form['nome']) ?>" placeholder="Ex.: Receitas">
                            <?= $mensagemErro('nome') ?>
                        </div>

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">Ícone</legend>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach (ICONES as $i => $icone): ?>
                                    <input type="radio" class="btn-check opcao-icone" name="icone" id="icone-<?= $i ?>" value="<?= $icone ?>" <?= $form['icone'] === $icone ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-secondary" for="icone-<?= $i ?>" title="<?= $icone ?>"><i class="bi <?= $icone ?>"></i><span class="visually-hidden"><?= $icone ?></span></label>
                                <?php endforeach; ?>
                            </div>
                            <?= $mensagemErro('icone') ?>
                        </fieldset>

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">Cor</legend>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach (CORES as $cor => $nomeCor): ?>
                                    <input type="radio" class="btn-check" name="cor" id="cor-<?= $cor ?>" value="<?= $cor ?>" <?= $form['cor'] === $cor ? 'checked' : '' ?>>
                                    <label class="btn btn-sm btn-outline-<?= $cor ?>" for="cor-<?= $cor ?>">
                                        <span class="amostra-cor bg-<?= $cor ?>"></span> <?= $nomeCor ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?= $mensagemErro('cor') ?>
                        </fieldset>

                        <div class="mb-3">
                            <label class="form-label" for="dica_referencia">Exemplo para o campo Referência <span class="text-muted small">(opcional)</span></label>
                            <input class="form-control<?= $invalido('dica_referencia') ?>" id="dica_referencia" name="dica_referencia" maxlength="120"
                                   value="<?= e($form['dica_referencia']) ?>" placeholder="Ex.: site ou livro de onde veio a receita">
                            <?= $mensagemErro('dica_referencia') ?>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="usa_projeto" name="usa_projeto" value="1" <?= $form['usa_projeto'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="usa_projeto">Usar estágio e dificuldade (como em Projetos)</label>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-<?= $form['id'] ? 'primary' : 'success' ?>" type="submit"><i class="bi bi-check-lg"></i> <?= $form['id'] ? 'Salvar alterações' : 'Criar categoria' ?></button>
                            <?php if ($form['id']): ?><a class="btn btn-outline-secondary" href="categorias.php">Cancelar</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="list-group list-group-flush">
                    <?php foreach ($categorias as $c): $qtd = (int) ($contagem[$c['id']] ?? 0); ?>
                        <div class="list-group-item d-flex flex-wrap align-items-center gap-2 <?= $c['ativa'] ? '' : 'bg-body-tertiary' ?>">
                            <span class="me-auto">
                                <?= badgeCategoria($c['nome'], $c['icone'], $c['cor'], $c['ativa'] ? '' : 'opacity-50') ?>
                                <a class="small ms-1" href="anotacoes.php?categoria=<?= $c['id'] ?>"><?= $qtd ?> anotação(ões)</a>
                                <?php if (!$c['usuario_id']): ?><span class="badge text-bg-light border fw-normal ms-1">Padrão</span><?php endif; ?>
                                <?php if (!$c['ativa']): ?><span class="badge text-bg-secondary fw-normal ms-1">Desativada</span><?php endif; ?>
                            </span>
                            <?php if ($c['usuario_id']): ?>
                                <form method="post" class="btn-group btn-group-sm" role="group" aria-label="Ações da categoria">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <a class="btn btn-outline-secondary" href="categorias.php?editar=<?= $c['id'] ?>"><i class="bi bi-pencil"></i> Editar</a>
                                    <button class="btn btn-outline-secondary" name="acao" value="alternar">
                                        <?= $c['ativa'] ? '<i class="bi bi-eye-slash"></i> Desativar' : '<i class="bi bi-eye"></i> Ativar' ?>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#excluir-<?= $c['id'] ?>">
                                        <i class="bi bi-trash"></i><span class="visually-hidden">Excluir</span>
                                    </button>
                                </form>
                                <div class="modal fade" id="excluir-<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="post" class="modal-content border-danger">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                            <div class="modal-header"><h2 class="modal-title h5">Excluir categoria</h2>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
                                            <div class="modal-body">
                                                Excluir a categoria <strong><?= e($c['nome']) ?></strong>?
                                                Só é possível excluir categorias sem anotações; se houver alguma, você poderá desativá-la.
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                <button class="btn btn-danger" name="acao" value="excluir">Excluir</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
// Espera $tituloPagina e, na área restrita, $usuario
$flash = lerFlash();
$paginaAtual = basename($_SERVER['SCRIPT_NAME']);
$ativo = fn($cond) => $cond ? ' active" aria-current="page' : '';
$soFavoritas = $paginaAtual === 'anotacoes.php' && !empty($_GET['favoritas']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina ?? 'Banco de Ideias') ?> | Banco de Ideias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/app.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#principal">Pular para o conteúdo</a>

<?php if (!empty($usuario)): ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="inicio.php">
            <i class="bi bi-lightbulb-fill text-warning"></i> Banco de Ideias
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link<?= $ativo($paginaAtual === 'inicio.php') ?>" href="inicio.php"><i class="bi bi-house"></i> Início</a></li>
                <li class="nav-item"><a class="nav-link<?= $ativo($paginaAtual === 'anotacoes.php' && !$soFavoritas) ?>" href="anotacoes.php"><i class="bi bi-collection"></i> Anotações</a></li>
                <li class="nav-item"><a class="nav-link<?= $ativo($soFavoritas) ?>" href="anotacoes.php?favoritas=1"><i class="bi bi-star"></i> Favoritas</a></li>
                <li class="nav-item"><a class="nav-link<?= $ativo($paginaAtual === 'categorias.php') ?>" href="categorias.php"><i class="bi bi-tags"></i> Categorias</a></li>
            </ul>

            <?php if (!in_array($paginaAtual, ['inicio.php', 'anotacoes.php'], true)): ?>
            <form class="my-2 my-lg-0 me-lg-2" role="search" action="anotacoes.php">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input class="form-control" type="search" name="q" placeholder="Buscar anotações…" aria-label="Buscar anotações">
                </div>
            </form>
            <?php endif; ?>

            <div class="d-flex gap-2 align-items-center">
                <a class="btn btn-primary btn-sm" href="anotacao_form.php"><i class="bi bi-plus-lg"></i> Nova anotação</a>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i> <?= e(explode(' ', $usuario['nome'])[0]) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header"><?= e($usuario['email']) ?></h6></li>
                        <li><a class="dropdown-item" href="anotacoes.php?situacao=arquivadas"><i class="bi bi-archive"></i> Arquivadas</a></li>
                        <li><a class="dropdown-item" href="anotacoes.php?situacao=lixeira"><i class="bi bi-trash"></i> Lixeira</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Sair</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main id="principal" class="flex-grow-1">
<?php if ($flash): [$tipoFlash, $textoFlash, $desfazer] = $flash; ?>
    <div class="container pt-3">
        <div class="alert alert-<?= e($tipoFlash) ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-0" role="status">
            <span class="me-auto"><?= e($textoFlash) ?></span>
            <?php if ($desfazer && !empty($usuario)): ?>
                <button type="button" class="btn btn-sm btn-light js-acao"
                        data-acao="<?= e($desfazer['acao']) ?>" data-id="<?= (int) $desfazer['id'] ?>">Desfazer</button>
            <?php endif; ?>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    </div>
<?php endif; ?>

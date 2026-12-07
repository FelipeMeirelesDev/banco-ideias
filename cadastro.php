<?php
// ===== Cadastro de usuário =====
require_once 'auth.php';

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $senha     = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if ($nome === '') {
        $erros[] = 'Informe seu nome.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (strlen($senha) < 6) {
        $erros[] = 'A senha precisa ter pelo menos 6 caracteres.';
    }
    if ($senha !== $confirmar) {
        $erros[] = 'As senhas não conferem.';
    }

    if (!$erros) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erros[] = 'Este e-mail já está cadastrado.';
        }
    }

    if (!$erros) {
        $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)');
        $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
        // Já entra direto, sem obrigar a digitar a senha de novo
        criarCookieLogin($pdo->lastInsertId());
        flash('success', 'Conta criada! Bem-vindo(a) ao seu espaço.');
        redirecionar('inicio.php');
    }
}

$tituloPagina = 'Criar conta';
include 'includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <h1 class="h3 fw-bold text-center mb-4">Criar conta</h1>

            <div class="card border-success shadow-sm">
                <div class="card-body p-4">
                    <?php if ($erros): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($erros as $erro): ?>
                                <div><?= e($erro) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label" for="nome">Nome</label>
                            <input type="text" class="form-control" id="nome" name="nome"
                                   value="<?= e($_POST['nome'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="senha">Senha</label>
                                <input type="password" class="form-control" id="senha" name="senha" minlength="6" required>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="confirmar">Confirmar senha</label>
                                <input type="password" class="form-control" id="confirmar" name="confirmar" minlength="6" required>
                            </div>
                        </div>
                        <button class="btn btn-success w-100" type="submit">
                            <i class="bi bi-person-plus"></i> Cadastrar
                        </button>
                    </form>
                </div>
            </div>

            <p class="text-center mt-3">Já tem conta? <a href="index.php">Entrar</a></p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

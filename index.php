<?php
// ===== Tela de login =====
require_once 'auth.php';

// Se já está logado, vai direto para o início
if (usuarioLogado($pdo)) {
    redirecionar('inicio.php');
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u && password_verify($senha, $u['senha'])) {
        criarCookieLogin($u['id']);
        redirecionar('inicio.php');
    }
    $erro = 'E-mail ou senha incorretos.';
}

$mensagens = [
    'restrito'   => ['warning', 'Faça login para acessar a área restrita.'],
    'saiu'       => ['info', 'Você saiu do sistema.'],
    'cadastrado' => ['success', 'Conta criada! Agora é só entrar.'],
    'instalado'  => ['success', 'Instalação concluída! Crie sua conta para começar.'],
    'migrado'    => ['success', 'Instalação concluída! ' . (int) ($_GET['qtd'] ?? 0)
                     . ' ideia(s) da versão anterior foram copiadas para a categoria Projetos.'],
];
$msg = $mensagens[$_GET['msg'] ?? ''] ?? null;

$tituloPagina = 'Entrar';
include 'includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <div class="text-center mb-4">
                <i class="bi bi-lightbulb-fill text-warning display-4"></i>
                <h1 class="h3 fw-bold mt-2">Banco de Ideias</h1>
                <p class="text-muted">Ideias, livros, filmes, estudos e reflexões num só lugar.</p>
            </div>

            <div class="card border-primary shadow-sm">
                <div class="card-body p-4">
                    <?php if ($msg): ?>
                        <div class="alert alert-<?= $msg[0] ?>"><?= $msg[1] ?></div>
                    <?php endif; ?>
                    <?php if ($erro): ?>
                        <div class="alert alert-danger"><?= e($erro) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="senha">Senha</label>
                            <input type="password" class="form-control" id="senha" name="senha" required>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-box-arrow-in-right"></i> Entrar
                        </button>
                    </form>
                </div>
            </div>

            <p class="text-center mt-3">
                Não tem conta? <a href="cadastro.php">Cadastre-se</a>
            </p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
// ===== Instalador =====
// Roda uma única vez em cada máquina:
//  1. cria o banco e as tabelas (database.sql)
//  2. cria o usuário MySQL "usuario_ideias" com uma senha aleatória
//  3. migra as ideias da versão 1, se existirem
//  4. grava o config.local.php (que não vai para o GitHub)
// Depois que o config.local.php existe, esta página fica bloqueada.

date_default_timezone_set('America/Sao_Paulo');
$arquivoLocal = __DIR__ . '/config.local.php';

if (is_file($arquivoLocal)) {
    header('Location: index.php');
    exit;
}

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

// Separa o .sql em comandos (ignora comentários "--")
function comandosSql($arquivo)
{
    $linhas = array_filter(file($arquivo), fn($l) => !preg_match('/^\s*--/', $l));
    return array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', implode('', $linhas))));
}

$erro = '';
$conteudoManual = null;
$host = $_POST['host'] ?? 'localhost';
$usuarioRoot = $_POST['usuario'] ?? 'root';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($host) ?: 'localhost';
    $usuarioRoot = trim($usuarioRoot) ?: 'root';
    $senhaRoot = $_POST['senha'] ?? '';

    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $usuarioRoot, $senhaRoot, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // 1. Banco e tabelas
        foreach (comandosSql(__DIR__ . '/database.sql') as $comando) {
            $pdo->exec($comando);
        }

        // 2. Usuário da aplicação, com acesso só a este banco
        $senhaApp = bin2hex(random_bytes(12));
        foreach (['localhost', '127.0.0.1'] as $origem) {
            $conta = "'usuario_ideias'@'$origem'";
            $pdo->exec("CREATE USER IF NOT EXISTS $conta IDENTIFIED BY " . $pdo->quote($senhaApp));
            $pdo->exec("ALTER USER $conta IDENTIFIED BY " . $pdo->quote($senhaApp));
            $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON banco_ideias.* TO $conta");
        }
        $pdo->exec('FLUSH PRIVILEGES');

        // 3. Migração da versão 1 (tabela ideias), sem apagar nada
        $migradas = 0;
        $temIdeias = $pdo->query("SHOW TABLES FROM banco_ideias LIKE 'ideias'")->fetchColumn();
        $semAnotacoes = !$pdo->query('SELECT COUNT(*) FROM banco_ideias.anotacoes')->fetchColumn();
        $primeiroUsuario = $pdo->query('SELECT MIN(id) FROM banco_ideias.usuarios')->fetchColumn();
        if ($temIdeias && $semAnotacoes && $primeiroUsuario) {
            $agora = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare('INSERT INTO banco_ideias.anotacoes
                (usuario_id, categoria_id, titulo, conteudo, dificuldade, estagio, data_registro, criado_em, atualizado_em)
                SELECT ?, 7, titulo, resumo, dificuldade, estagio, ?, ?, ? FROM banco_ideias.ideias');
            $stmt->execute([$primeiroUsuario, date('Y-m-d'), $agora, $agora]);
            $migradas = $stmt->rowCount();
        }

        // 4. Arquivo de configuração local
        $conteudo = "<?php\n"
            . "// Gerado pelo instalador em " . date('d/m/Y H:i') . ".\n"
            . "// NÃO envie este arquivo para o GitHub (ele já está no .gitignore).\n"
            . '$DB_HOST = ' . var_export($host, true) . ";\n"
            . "\$DB_NOME = 'banco_ideias';\n"
            . "\$DB_USER = 'usuario_ideias';\n"
            . '$DB_PASS = ' . var_export($senhaApp, true) . ";\n"
            . "define('CHAVE_SECRETA', " . var_export(bin2hex(random_bytes(32)), true) . ");\n";

        if (@file_put_contents($arquivoLocal, $conteudo) === false) {
            $conteudoManual = $conteudo; // sem permissão de escrita: mostra para copiar
        } else {
            header('Location: index.php?msg=' . ($migradas ? 'migrado&qtd=' . $migradas : 'instalado'));
            exit;
        }
    } catch (PDOException $e) {
        $erro = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalação | Banco de Ideias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container py-5" style="max-width: 640px">
    <div class="text-center mb-4">
        <i class="bi bi-lightbulb-fill text-warning display-4"></i>
        <h1 class="h3 fw-bold mt-2">Instalar o Banco de Ideias</h1>
        <p class="text-muted">Isso só precisa ser feito uma vez nesta máquina.</p>
    </div>

    <?php if ($conteudoManual): ?>
        <div class="card border-warning shadow-sm">
            <div class="card-body">
                <h2 class="h5">Quase lá!</h2>
                <p>O banco foi criado, mas o PHP não tem permissão para gravar arquivos nesta pasta.
                   Crie um arquivo chamado <code>config.local.php</code> na pasta do projeto com o conteúdo abaixo:</p>
                <pre class="bg-dark text-light p-3 rounded small"><?= h($conteudoManual) ?></pre>
                <a class="btn btn-primary" href="index.php">Já criei, ir para o login</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-primary shadow-sm">
            <div class="card-body p-4">
                <?php if ($erro): ?>
                    <div class="alert alert-danger">
                        <strong>Não foi possível conectar ou instalar.</strong><br>
                        <small><?= h($erro) ?></small><br>
                        <small>Confira se o MySQL está ligado no XAMPP e se o usuário e a senha estão certos.</small>
                    </div>
                <?php endif; ?>

                <p>Informe um usuário <strong>administrador</strong> do seu MySQL. No XAMPP o padrão é
                   <code>root</code> sem senha. Esses dados são usados só agora e não ficam salvos.</p>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label" for="host">Servidor MySQL</label>
                        <input class="form-control" id="host" name="host" value="<?= h($host) ?>">
                    </div>
                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="usuario">Usuário administrador</label>
                            <input class="form-control" id="usuario" name="usuario" value="<?= h($usuarioRoot) ?>">
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="senha">Senha</label>
                            <input class="form-control" id="senha" name="senha" type="password" placeholder="(em branco no XAMPP)">
                        </div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="bi bi-gear"></i> Instalar</button>
                </form>

                <hr>
                <p class="small text-muted mb-0">
                    O instalador cria o banco <code>banco_ideias</code>, um usuário MySQL próprio com senha
                    aleatória e o arquivo <code>config.local.php</code>. Se você já usava a versão anterior,
                    suas ideias são copiadas para a categoria <em>Projetos</em> e nada é apagado.
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>

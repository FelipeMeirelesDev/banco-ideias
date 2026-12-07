<?php
// ===== Configuração geral =====
// As credenciais ficam em config.local.php, que não vai para o GitHub.
// Se ele ainda não existe, a pessoa é levada ao instalador.

ob_start(); // permite enviar cookies/redirecionar mesmo depois de começar o HTML
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

if (!is_file(__DIR__ . '/config.local.php')) {
    header('Location: instalar.php');
    exit;
}
require __DIR__ . '/config.local.php';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NOME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Erro ao conectar ao banco de dados: ' . htmlspecialchars($e->getMessage())
        . '<br>Confira o config.local.php ou apague-o e abra o instalar.php de novo.');
}

require_once __DIR__ . '/funcoes.php';

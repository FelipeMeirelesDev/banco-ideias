<?php
// Devolve o conteúdo formatado para a aba "Visualizar" do formulário
require_once 'auth.php';
exigirLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
verificarCsrf();

header('Content-Type: text/html; charset=UTF-8');
echo markdown($_POST['conteudo'] ?? '');

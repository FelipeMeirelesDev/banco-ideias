<?php
// ===== Autenticação por Cookie, proteção CSRF e mensagens =====
// O cookie de login guarda "id_do_usuario|assinatura". A assinatura é um
// HMAC feito com a CHAVE_SECRETA: se alguém trocar o id no navegador, a
// assinatura deixa de bater e o acesso é negado.

require_once __DIR__ . '/config.php';

define('NOME_COOKIE', 'banco_ideias_login');
define('DURACAO_COOKIE', 60 * 60 * 2); // 2 horas, renovadas a cada página aberta

function opcoesCookie($expira)
{
    return [
        'expires'  => $expira,
        'path'     => '/',
        'httponly' => true,   // o JavaScript não consegue ler
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ];
}

function assinar($valor)
{
    return hash_hmac('sha256', (string) $valor, CHAVE_SECRETA);
}

function criarCookieLogin($idUsuario)
{
    $valor = $idUsuario . '|' . assinar($idUsuario);
    setcookie(NOME_COOKIE, $valor, opcoesCookie(time() + DURACAO_COOKIE));
    $_COOKIE[NOME_COOKIE] = $valor;
}

function apagarCookieLogin()
{
    setcookie(NOME_COOKIE, '', opcoesCookie(time() - 3600));
    unset($_COOKIE[NOME_COOKIE]);
}

// Retorna o usuário logado (array) ou null
function usuarioLogado($pdo)
{
    $partes = explode('|', $_COOKIE[NOME_COOKIE] ?? '');
    if (count($partes) !== 2 || !hash_equals(assinar($partes[0]), $partes[1])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE id = ?');
    $stmt->execute([(int) $partes[0]]);
    return $stmt->fetch() ?: null;
}

// Coloque no topo de toda página da área restrita
function exigirLogin($pdo)
{
    $usuario = usuarioLogado($pdo);
    if (!$usuario) {
        redirecionar('index.php?msg=restrito');
    }
    criarCookieLogin($usuario['id']); // renova o prazo enquanto a pessoa usa o sistema
    return $usuario;
}

// ----- CSRF: impede que outro site envie formulários em nome do usuário -----
function tokenCsrf()
{
    return assinar('csrf|' . ($_COOKIE[NOME_COOKIE] ?? ''));
}

function campoCsrf()
{
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function verificarCsrf()
{
    if (!hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        die('Requisição inválida. Volte à página anterior, recarregue e tente de novo.');
    }
}

// ----- Mensagens de retorno ("Anotação salva com sucesso.") -----
// Ficam num cookie de curta duração e aparecem uma vez na próxima página.
// $desfazer = ['acao' => 'restaurar', 'id' => 5] mostra um botão "Desfazer".
function flash($tipo, $texto, $desfazer = null)
{
    $valor = json_encode([$tipo, $texto, $desfazer], JSON_UNESCAPED_UNICODE);
    setcookie('banco_ideias_flash', $valor, opcoesCookie(time() + 60));
}

function lerFlash()
{
    if (empty($_COOKIE['banco_ideias_flash'])) {
        return null;
    }
    $dados = json_decode($_COOKIE['banco_ideias_flash'], true);
    setcookie('banco_ideias_flash', '', opcoesCookie(time() - 3600));
    return (is_array($dados) && count($dados) === 3) ? $dados : null;
}

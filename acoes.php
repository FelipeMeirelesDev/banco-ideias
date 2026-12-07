<?php
// ===== Ações rápidas sobre anotações =====
// Recebe POST do formulário oculto (footer) e dos formulários de captura.
// Sempre confere se a anotação pertence ao usuário logado.
require_once 'auth.php';
$usuario = exigirLogin($pdo);
$uid = $usuario['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('inicio.php');
}
verificarCsrf();

$acao   = $_POST['acao'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$voltar = urlSegura($_POST['voltar'] ?? '', 'anotacoes.php');

// ---------- Captura rápida (início) ----------
if ($acao === 'captura_rapida') {
    $texto = trim($_POST['texto'] ?? '');
    if ($texto === '') {
        flash('warning', 'Escreva alguma coisa antes de guardar.');
        redirecionar('inicio.php');
    }
    $categorias = categoriasVisiveis($pdo, $uid, true);
    $catId = (int) ($_POST['categoria_id'] ?? 0);
    $cat = $categorias[$catId] ?? ($categorias[1] ?? reset($categorias));

    // Título = primeira linha, encurtada
    $primeira = trim(strtok($texto, "\n"));
    $titulo = mb_strlen($primeira) > 80 ? mb_substr($primeira, 0, 77) . '…' : $primeira;

    $stmt = $pdo->prepare('INSERT INTO anotacoes
        (usuario_id, categoria_id, titulo, conteudo, estagio, data_registro, criado_em, atualizado_em)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$uid, $cat['id'], $titulo, $texto, $cat['usa_projeto'] ? 'Rascunho' : null,
                    date('Y-m-d'), agora(), agora()]);
    flash('success', 'Anotação salva com sucesso em ' . $cat['nome'] . '.');
    redirecionar('inicio.php');
}

// ---------- Esvaziar lixeira ----------
if ($acao === 'esvaziar_lixeira') {
    $stmt = $pdo->prepare('DELETE FROM anotacoes WHERE usuario_id = ? AND excluida_em IS NOT NULL');
    $stmt->execute([$uid]);
    limparEtiquetasSemUso($pdo, $uid);
    flash('secondary', $stmt->rowCount() . ' anotação(ões) excluída(s) definitivamente.');
    redirecionar('anotacoes.php?situacao=lixeira');
}

// ---------- Ações sobre uma anotação ----------
$stmt = $pdo->prepare('SELECT a.*, c.usa_projeto FROM anotacoes a
                       JOIN categorias c ON c.id = a.categoria_id
                       WHERE a.id = ? AND a.usuario_id = ?');
$stmt->execute([$id, $uid]);
$a = $stmt->fetch();

if (!$a) {
    flash('danger', 'Anotação não encontrada.');
    redirecionar('anotacoes.php');
}

$atualizar = fn($sql, $params) => $pdo->prepare("UPDATE anotacoes SET $sql WHERE id = ? AND usuario_id = ?")
                                      ->execute([...$params, $id, $uid]);

switch ($acao) {
    case 'favoritar':
        $atualizar('favorita = ?', [$a['favorita'] ? 0 : 1]);
        flash('success', $a['favorita'] ? 'Removida dos favoritos.' : 'Adicionada aos favoritos.');
        break;

    case 'arquivar':
        $atualizar('arquivada = 1', []);
        flash('secondary', 'Anotação arquivada.', ['acao' => 'desarquivar', 'id' => $id]);
        break;

    case 'desarquivar':
        $atualizar('arquivada = 0', []);
        flash('success', 'Anotação restaurada.');
        break;

    case 'lixeira':
        $atualizar('excluida_em = ?', [agora()]);
        flash('secondary', 'Anotação movida para a lixeira.', ['acao' => 'restaurar', 'id' => $id]);
        break;

    case 'restaurar':
        $atualizar('excluida_em = NULL', []);
        flash('success', 'Anotação restaurada.');
        break;

    case 'excluir_definitivo':
        if ($a['excluida_em']) { // só apaga de vez o que já está na lixeira
            $pdo->prepare('DELETE FROM anotacoes WHERE id = ? AND usuario_id = ?')->execute([$id, $uid]);
            limparEtiquetasSemUso($pdo, $uid);
            flash('secondary', 'Anotação excluída definitivamente.');
        }
        redirecionar('anotacoes.php?situacao=lixeira');

    case 'avancar':
        $proximo = $a['usa_projeto'] ? proximoEstagio($a['estagio']) : null;
        if ($proximo) {
            $atualizar('estagio = ?, atualizado_em = ?', [$proximo, agora()]);
            flash('primary', 'O projeto avançou para "' . $proximo . '".');
        }
        break;

    default:
        flash('danger', 'Ação desconhecida.');
}

redirecionar($voltar);

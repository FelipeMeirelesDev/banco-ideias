<?php
// ===== Funções auxiliares usadas em várias páginas =====

const DIFICULDADES = ['Fácil', 'Média', 'Difícil'];
const ESTAGIOS     = ['Rascunho', 'Validando', 'Em execução'];

// Cores do Bootstrap permitidas nas categorias (nome técnico => nome na tela)
const CORES = [
    'primary'   => 'Azul',
    'info'      => 'Azul-claro',
    'success'   => 'Verde',
    'warning'   => 'Amarelo',
    'danger'    => 'Vermelho',
    'secondary' => 'Cinza',
    'dark'      => 'Preto',
];

const ICONES = [
    'bi-lightbulb', 'bi-book', 'bi-film', 'bi-tv', 'bi-journal-bookmark', 'bi-mortarboard',
    'bi-person-heart', 'bi-kanban', 'bi-egg-fried', 'bi-cup-hot', 'bi-music-note-beamed',
    'bi-heart-pulse', 'bi-briefcase', 'bi-globe-americas', 'bi-camera', 'bi-controller',
    'bi-chat-quote', 'bi-pencil', 'bi-star', 'bi-tag',
];

// ---------------------------------------------------------------- básicos

function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function redirecionar($url)
{
    header('Location: ' . $url);
    exit;
}

// Só aceita endereços internos (ex.: "anotacoes.php?q=livro"), nunca outro site
function urlSegura($url, $padrao = 'inicio.php')
{
    return preg_match('/^[a-z_]+\.php(\?\S*)?$/', (string) $url) ? $url : $padrao;
}

function urlAtual()
{
    $pagina = basename($_SERVER['SCRIPT_NAME']);
    return $pagina . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
}

// Monta "pagina.php?a=1&b=2" ignorando parâmetros vazios
function urlCom($pagina, array $params)
{
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== false);
    return $pagina . ($params ? '?' . http_build_query($params) : '');
}

function agora()
{
    return date('Y-m-d H:i:s');
}

function dataValida($data)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $data);
    return $d && $d->format('Y-m-d') === $data;
}

function dataBr($data, $comHora = false)
{
    if (!$data) {
        return '';
    }
    $t = strtotime($data);
    return date('d/m/Y', $t) . ($comHora ? ' às ' . date('H:i', $t) : '');
}

// "hoje", "ontem", "há 3 dias" ou a data
function tempoRelativo($data)
{
    $dias = (int) floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($data)))) / 86400);
    if ($dias <= 0) return 'hoje às ' . date('H:i', strtotime($data));
    if ($dias === 1) return 'ontem';
    if ($dias < 7) return "há $dias dias";
    return dataBr($data);
}

// ------------------------------------------------------------ categorias

// Categorias padrão + as do usuário, indexadas pelo id
function categoriasVisiveis($pdo, $usuarioId, $somenteAtivas = false)
{
    $sql = 'SELECT * FROM categorias WHERE (usuario_id IS NULL OR usuario_id = ?)'
         . ($somenteAtivas ? ' AND ativa = 1' : '')
         . ' ORDER BY usuario_id IS NOT NULL, nome';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuarioId]);
    $lista = [];
    foreach ($stmt as $c) {
        $lista[$c['id']] = $c;
    }
    return $lista;
}

// Etiqueta colorida com ícone + nome (não depende só da cor)
function badgeCategoria($nome, $icone, $cor, $classe = '')
{
    return '<span class="badge text-bg-' . e($cor) . ' ' . $classe . '"><i class="bi ' . e($icone)
         . '" aria-hidden="true"></i> ' . e($nome) . '</span>';
}

// -------------------------------------------------------- estágio/dificuldade

function corDificuldade($d)
{
    return ['Fácil' => 'success', 'Média' => 'warning', 'Difícil' => 'danger'][$d] ?? 'secondary';
}

function corEstagio($e)
{
    return ['Rascunho' => 'secondary', 'Validando' => 'info', 'Em execução' => 'primary'][$e] ?? 'secondary';
}

function iconeEstagio($e)
{
    return ['Rascunho' => 'bi-pencil', 'Validando' => 'bi-search', 'Em execução' => 'bi-rocket-takeoff'][$e] ?? 'bi-circle';
}

function proximoEstagio($estagio)
{
    $i = array_search($estagio, ESTAGIOS, true);
    return ($i !== false && isset(ESTAGIOS[$i + 1])) ? ESTAGIOS[$i + 1] : null;
}

function badgesProjeto($a)
{
    $h = '';
    if (!empty($a['estagio'])) {
        $h .= '<span class="badge rounded-pill border border-' . corEstagio($a['estagio']) . ' text-' . corEstagio($a['estagio'])
            . '-emphasis bg-' . corEstagio($a['estagio']) . '-subtle"><i class="bi ' . iconeEstagio($a['estagio'])
            . '" aria-hidden="true"></i> ' . e($a['estagio']) . '</span> ';
    }
    if (!empty($a['dificuldade'])) {
        $h .= '<span class="badge rounded-pill text-bg-' . corDificuldade($a['dificuldade'])
            . '"><i class="bi bi-speedometer2" aria-hidden="true"></i> ' . e($a['dificuldade']) . '</span>';
    }
    return $h;
}

// ------------------------------------------------------------- etiquetas

function semAcento($texto)
{
    return strtr(mb_strtolower((string) $texto), [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ]);
}

// "Produtividade, #hábitos, habitos" => ['produtividade', 'hábitos']
function normalizarEtiquetas($texto)
{
    $lista = [];
    foreach (explode(',', (string) $texto) as $t) {
        $t = mb_strtolower(trim(ltrim(trim(preg_replace('/\s+/u', ' ', $t)), '#')));
        if ($t === '') {
            continue;
        }
        $t = mb_substr($t, 0, 40);
        $lista[semAcento($t)] ??= $t; // ignora repetidas, mesmo com acento diferente
    }
    return array_slice(array_values($lista), 0, 15);
}

function salvarEtiquetas($pdo, $usuarioId, $anotacaoId, array $nomes)
{
    $pdo->prepare('DELETE FROM anotacao_etiqueta WHERE anotacao_id = ?')->execute([$anotacaoId]);

    $inserir = $pdo->prepare('INSERT IGNORE INTO etiquetas (usuario_id, nome) VALUES (?, ?)');
    $buscar  = $pdo->prepare('SELECT id FROM etiquetas WHERE usuario_id = ? AND nome = ?');
    $ligar   = $pdo->prepare('INSERT IGNORE INTO anotacao_etiqueta (anotacao_id, etiqueta_id) VALUES (?, ?)');

    foreach ($nomes as $nome) {
        $inserir->execute([$usuarioId, $nome]); // se já existe, reaproveita
        $buscar->execute([$usuarioId, $nome]);
        if ($idEtiqueta = $buscar->fetchColumn()) {
            $ligar->execute([$anotacaoId, $idEtiqueta]);
        }
    }
    limparEtiquetasSemUso($pdo, $usuarioId);
}

function limparEtiquetasSemUso($pdo, $usuarioId)
{
    $pdo->prepare('DELETE t FROM etiquetas t
                   LEFT JOIN anotacao_etiqueta ae ON ae.etiqueta_id = t.id
                   WHERE t.usuario_id = ? AND ae.etiqueta_id IS NULL')->execute([$usuarioId]);
}

// [id_anotacao => ['etiqueta1', 'etiqueta2']]
function etiquetasDasAnotacoes($pdo, array $ids)
{
    $resultado = array_fill_keys($ids, []);
    if (!$ids) {
        return $resultado;
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT ae.anotacao_id, t.nome FROM anotacao_etiqueta ae
                           JOIN etiquetas t ON t.id = ae.etiqueta_id
                           WHERE ae.anotacao_id IN ($marcas) ORDER BY t.nome");
    $stmt->execute(array_values($ids));
    foreach ($stmt as $linha) {
        $resultado[$linha['anotacao_id']][] = $linha['nome'];
    }
    return $resultado;
}

// Etiquetas mais usadas pelo usuário (fora da lixeira), com contagem
function etiquetasMaisUsadas($pdo, $usuarioId, $limite = 20)
{
    $stmt = $pdo->prepare('SELECT t.nome, COUNT(*) AS total FROM etiquetas t
                           JOIN anotacao_etiqueta ae ON ae.etiqueta_id = t.id
                           JOIN anotacoes a ON a.id = ae.anotacao_id AND a.excluida_em IS NULL
                           WHERE t.usuario_id = ?
                           GROUP BY t.id, t.nome ORDER BY total DESC, t.nome LIMIT ' . (int) $limite);
    $stmt->execute([$usuarioId]);
    return $stmt->fetchAll();
}

function linksEtiquetas(array $nomes, $termos = [])
{
    $h = '';
    foreach ($nomes as $n) {
        $h .= '<a class="badge etiqueta" href="' . e(urlCom('anotacoes.php', ['etiqueta' => $n])) . '">#'
            . destacar($n, $termos) . '</a> ';
    }
    return $h;
}

// ------------------------------------------------- busca e destaque

// "livro  receita" => ['livro', 'receita']
function termosBusca($q)
{
    $termos = preg_split('/\s+/u', trim((string) $q), -1, PREG_SPLIT_NO_EMPTY);
    return array_slice(array_map(fn($t) => mb_substr($t, 0, 50), $termos), 0, 6);
}

// Escapa o texto e marca com <mark> os termos buscados (ignora acento e maiúscula)
function destacar($texto, array $termos)
{
    $texto = (string) $texto;
    if (!$termos || $texto === '') {
        return e($texto);
    }
    $normal  = semAcento($texto); // mesmo número de caracteres que o original
    $marcado = array_fill(0, mb_strlen($texto), false);
    foreach ($termos as $termo) {
        $t = semAcento($termo);
        $tam = mb_strlen($t);
        $pos = 0;
        while ($tam && ($pos = mb_strpos($normal, $t, $pos)) !== false) {
            for ($i = $pos; $i < $pos + $tam; $i++) {
                $marcado[$i] = true;
            }
            $pos += $tam;
        }
    }
    $html = '';
    $aberto = false;
    foreach (mb_str_split($texto) as $i => $char) {
        if ($marcado[$i] && !$aberto) { $html .= '<mark>'; $aberto = true; }
        if (!$marcado[$i] && $aberto) { $html .= '</mark>'; $aberto = false; }
        $html .= e($char);
    }
    return $html . ($aberto ? '</mark>' : '');
}

// Remove a marcação (**negrito**, # título...) para mostrar um trecho limpo
function textoPlano($md)
{
    $t = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', (string) $md);
    $t = preg_replace('/^\s*([-*]|\d+[.)])\s+/mu', '• ', $t);     // itens de lista
    $t = preg_replace('/^\s{0,3}(#{1,3}|>)\s*/mu', '', $t);       // títulos e citações
    $t = str_replace(['**', '*'], '', $t);
    return trim(preg_replace('/\s+/u', ' ', $t));
}

// Trecho do conteúdo; se houver busca, mostra a parte onde o termo aparece
function trechoComDestaque($conteudo, array $termos, $tamanho = 200)
{
    $plano = textoPlano($conteudo);
    $inicio = 0;
    if ($termos) {
        $normal = semAcento($plano);
        $posicoes = [];
        foreach ($termos as $t) {
            $p = mb_strpos($normal, semAcento($t));
            if ($p !== false) $posicoes[] = $p;
        }
        if ($posicoes) $inicio = max(0, min($posicoes) - 50);
    }
    $trecho = mb_substr($plano, $inicio, $tamanho);
    return ($inicio > 0 ? '… ' : '') . destacar($trecho, $termos)
         . (mb_strlen($plano) > $inicio + $tamanho ? ' …' : '');
}

// ------------------------------------------- formatação simples (markdown)
// Primeiro escapa todo o HTML, depois aplica a formatação: o usuário nunca
// consegue injetar HTML ou JavaScript na página.

function formatarLinha($texto)
{
    $s = e($texto);
    $s = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u',
                      '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>', $s);
    $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $s);
    return $s;
}

function markdown($texto)
{
    $html = '';
    $paragrafo = [];
    $citacao = [];
    $lista = null;

    $fechar = function () use (&$html, &$paragrafo, &$citacao, &$lista) {
        if ($paragrafo) { $html .= '<p>' . implode('<br>', $paragrafo) . '</p>'; $paragrafo = []; }
        if ($citacao)   { $html .= '<blockquote>' . implode('<br>', $citacao) . '</blockquote>'; $citacao = []; }
        if ($lista)     { $html .= "</$lista>"; $lista = null; }
    };

    foreach (preg_split('/\r\n|\r|\n/', (string) $texto) as $linha) {
        $linha = rtrim($linha);
        if (trim($linha) === '') {
            $fechar();
        } elseif (preg_match('/^(#{1,3})\s+(.+)$/u', $linha, $m)) {
            $fechar();
            $n = strlen($m[1]) + 2; // # vira h3, ## vira h4, ### vira h5
            $html .= "<h$n>" . formatarLinha($m[2]) . "</h$n>";
        } elseif (preg_match('/^>\s?(.*)$/u', $linha, $m)) {
            if (!$citacao) $fechar();
            $citacao[] = formatarLinha($m[1]);
        } elseif (preg_match('/^\s*([-*]|\d+[.)])\s+(.+)$/u', $linha, $m)) {
            $tipo = ctype_digit($m[1][0]) ? 'ol' : 'ul';
            if ($lista !== $tipo) { $fechar(); $html .= "<$tipo>"; $lista = $tipo; }
            $html .= '<li>' . formatarLinha($m[2]) . '</li>';
        } else {
            if ($citacao || $lista) $fechar();
            $paragrafo[] = formatarLinha($linha);
        }
    }
    $fechar();
    return $html;
}

// ----------------------------------------------------------- componentes

// Grupo de botões de ação de uma anotação (cards, lista e tela de leitura)
function botoesAcoes($a, $mostrarAbrir = true)
{
    $id = (int) $a['id'];
    $titulo = e($a['titulo']);

    if (!empty($a['excluida_em'])) {
        return '<div class="btn-group btn-group-sm" role="group" aria-label="Ações">'
            . '<button type="button" class="btn btn-outline-success js-acao" data-acao="restaurar" data-id="' . $id . '">'
            . '<i class="bi bi-arrow-counterclockwise"></i> Restaurar</button>'
            . '<button type="button" class="btn btn-outline-danger js-acao" data-acao="excluir_definitivo" data-id="' . $id . '"'
            . ' data-confirmar="A anotação &quot;' . $titulo . '&quot; será apagada para sempre. Essa ação não pode ser desfeita."'
            . ' data-confirmar-botao="Excluir definitivamente"><i class="bi bi-trash3"></i> Excluir de vez</button></div>';
    }

    $fav = !empty($a['favorita']);
    $h = '<div class="btn-group btn-group-sm" role="group" aria-label="Ações da anotação">';
    if ($mostrarAbrir) {
        $h .= '<a class="btn btn-outline-secondary" href="ver.php?id=' . $id . '"><i class="bi bi-eye"></i> Abrir</a>';
    }
    $h .= '<a class="btn btn-outline-secondary" href="anotacao_form.php?id=' . $id . '"><i class="bi bi-pencil"></i> Editar</a>';
    $h .= '<button type="button" class="btn btn-outline-warning js-acao" data-acao="favoritar" data-id="' . $id . '"'
        . ' title="' . ($fav ? 'Remover dos favoritos' : 'Favoritar') . '" aria-pressed="' . ($fav ? 'true' : 'false') . '">'
        . '<i class="bi ' . ($fav ? 'bi-star-fill' : 'bi-star') . '"></i>'
        . '<span class="visually-hidden">' . ($fav ? 'Remover dos favoritos' : 'Favoritar') . '</span></button>';

    $h .= '<div class="btn-group btn-group-sm" role="group">'
        . '<button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Mais ações">'
        . '<i class="bi bi-three-dots"></i><span class="visually-hidden">Mais ações</span></button>'
        . '<ul class="dropdown-menu dropdown-menu-end">';
    if (!empty($a['usa_projeto']) && ($prox = proximoEstagio($a['estagio'] ?? ''))) {
        $h .= '<li><button type="button" class="dropdown-item js-acao" data-acao="avancar" data-id="' . $id . '">'
            . '<i class="bi bi-arrow-right-circle"></i> Avançar para ' . e($prox) . '</button></li>';
    }
    $h .= !empty($a['arquivada'])
        ? '<li><button type="button" class="dropdown-item js-acao" data-acao="desarquivar" data-id="' . $id . '"><i class="bi bi-box-arrow-up"></i> Desarquivar</button></li>'
        : '<li><button type="button" class="dropdown-item js-acao" data-acao="arquivar" data-id="' . $id . '"><i class="bi bi-archive"></i> Arquivar</button></li>';
    $h .= '<li><hr class="dropdown-divider"></li>'
        . '<li><button type="button" class="dropdown-item text-danger js-acao" data-acao="lixeira" data-id="' . $id . '">'
        . '<i class="bi bi-trash"></i> Mover para a lixeira</button></li></ul></div></div>';
    return $h;
}

function paginacao($pagina, $totalPaginas, $base, array $params)
{
    if ($totalPaginas <= 1) {
        return '';
    }
    $link = fn($p) => e(urlCom($base, array_merge($params, ['pagina' => $p > 1 ? $p : ''])));
    $h = '<nav aria-label="Páginas de resultados"><ul class="pagination justify-content-center flex-wrap">';
    $h .= '<li class="page-item' . ($pagina <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . $link($pagina - 1) . '">Anterior</a></li>';
    $anterior = 0;
    for ($p = 1; $p <= $totalPaginas; $p++) {
        if ($p !== 1 && $p !== $totalPaginas && abs($p - $pagina) > 2) {
            continue;
        }
        if ($anterior && $p - $anterior > 1) {
            $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $h .= '<li class="page-item' . ($p === $pagina ? ' active" aria-current="page' : '') . '"><a class="page-link" href="' . $link($p) . '">' . $p . '</a></li>';
        $anterior = $p;
    }
    $h .= '<li class="page-item' . ($pagina >= $totalPaginas ? ' disabled' : '') . '"><a class="page-link" href="' . $link($pagina + 1) . '">Próxima</a></li>';
    return $h . '</ul></nav>';
}

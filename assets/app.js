/* ===== Comportamentos da interface ===== */
(function () {
    'use strict';

    // ---------- Botões de ação (favoritar, arquivar, lixeira, restaurar...) ----------
    const formAcao = document.getElementById('form-acao');
    const modalEl = document.getElementById('modalConfirmar');
    let pendente = null;

    function enviarAcao(acao, id) {
        formAcao.querySelector('[name=acao]').value = acao;
        formAcao.querySelector('[name=id]').value = id || '';
        formAcao.submit();
    }

    document.addEventListener('click', function (ev) {
        const botao = ev.target.closest('.js-acao');
        if (!botao || !formAcao) return;
        ev.preventDefault();
        const d = botao.dataset;
        if (d.confirmar && modalEl) {
            document.getElementById('confirmarTexto').textContent = d.confirmar;
            document.getElementById('confirmarBotao').textContent = d.confirmarBotao || 'Confirmar';
            pendente = [d.acao, d.id];
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            enviarAcao(d.acao, d.id);
        }
    });

    const botaoConfirmar = document.getElementById('confirmarBotao');
    if (botaoConfirmar) {
        botaoConfirmar.addEventListener('click', function () {
            if (pendente) enviarAcao(pendente[0], pendente[1]);
        });
    }

    // ---------- Tecla "/" leva para a busca ----------
    document.addEventListener('keydown', function (ev) {
        const tag = (document.activeElement && document.activeElement.tagName) || '';
        if (ev.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
            const busca = document.querySelector('input[type=search][name=q]');
            if (busca) { ev.preventDefault(); busca.focus(); busca.select(); }
        }
    });

    // ---------- Ctrl+Enter envia formulários de texto ----------
    document.querySelectorAll('[data-ctrl-enter]').forEach(function (campo) {
        campo.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey)) {
                ev.preventDefault();
                campo.form.requestSubmit();
            }
        });
    });

    // ---------- Apaga rascunhos de anotações que já foram salvas ----------
    document.querySelectorAll('[data-limpar-rascunho]').forEach(function (el) {
        try { localStorage.removeItem(el.dataset.limparRascunho); } catch (e) { /* sem armazenamento */ }
    });

    // ---------- Formulário de anotação ----------
    const form = document.getElementById('form-anotacao');
    if (!form) return;

    const conteudo = form.elements.conteudo;
    const selCategoria = form.elements.categoria_id;
    const camposProjeto = document.getElementById('campos-projeto');
    const referencia = form.elements.referencia;

    // Mostra estágio/dificuldade só em categorias de projeto e troca a dica da referência
    function atualizarCategoria() {
        const opcao = selCategoria.selectedOptions[0];
        const ehProjeto = !!opcao && opcao.dataset.projeto === '1';
        camposProjeto.classList.toggle('d-none', !ehProjeto);
        camposProjeto.querySelectorAll('input, select').forEach(function (c) { c.disabled = !ehProjeto; });
        referencia.placeholder = (opcao && opcao.dataset.dica) || 'Livro, autor, episódio, versículo, link…';
    }
    selCategoria.addEventListener('change', atualizarCategoria);
    atualizarCategoria();

    // Barra de formatação
    function formatar(tipo) {
        const ini = conteudo.selectionStart, fim = conteudo.selectionEnd;
        const sel = conteudo.value.slice(ini, fim);
        const prefixos = { titulo: '## ', lista: '- ', citacao: '> ' };

        if (prefixos[tipo] || tipo === 'numerada') {
            const inicioLinha = conteudo.value.lastIndexOf('\n', ini - 1) + 1;
            const bloco = conteudo.value.slice(inicioLinha, fim);
            const novo = bloco.split('\n').map(function (l, i) {
                return (tipo === 'numerada' ? (i + 1) + '. ' : prefixos[tipo]) + l;
            }).join('\n');
            conteudo.setRangeText(novo, inicioLinha, fim, 'end');
        } else {
            const modelos = {
                negrito: ['**', '**', 'texto em negrito'],
                italico: ['*', '*', 'texto em itálico'],
                link: ['[', '](https://)', 'texto do link'],
            };
            const [antes, depois, exemplo] = modelos[tipo];
            const texto = sel || exemplo;
            conteudo.setRangeText(antes + texto + depois, ini, fim, 'end');
            conteudo.setSelectionRange(ini + antes.length, ini + antes.length + texto.length);
        }
        conteudo.focus();
        conteudo.dispatchEvent(new Event('input', { bubbles: true }));
    }
    form.querySelectorAll('[data-formato]').forEach(function (b) {
        b.addEventListener('click', function () { formatar(b.dataset.formato); });
    });
    conteudo.addEventListener('keydown', function (ev) {
        if (!(ev.ctrlKey || ev.metaKey)) return;
        if (ev.key.toLowerCase() === 'b') { ev.preventDefault(); formatar('negrito'); }
        if (ev.key.toLowerCase() === 'i') { ev.preventDefault(); formatar('italico'); }
    });

    // Aba "Visualizar": o servidor formata o texto com segurança
    const abaPreview = document.getElementById('aba-visualizar');
    const preview = document.getElementById('preview');
    abaPreview.addEventListener('shown.bs.tab', function () {
        preview.innerHTML = '<p class="text-muted">Carregando…</p>';
        const dados = new FormData();
        dados.append('csrf', form.elements.csrf.value);
        dados.append('conteudo', conteudo.value);
        fetch('preview.php', { method: 'POST', body: dados, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
            .then(function (html) {
                preview.innerHTML = html || '<p class="text-muted">Nada para visualizar ainda.</p>';
            })
            .catch(function () {
                preview.innerHTML = '<p class="text-danger">Não foi possível gerar a visualização.</p>';
            });
    });

    // Sugestões de etiquetas
    form.querySelectorAll('.js-sugestao-etiqueta').forEach(function (b) {
        b.addEventListener('click', function () {
            const campo = form.elements.etiquetas;
            const atuais = campo.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            if (!atuais.map(function (s) { return s.toLowerCase(); }).includes(b.dataset.etiqueta)) {
                atuais.push(b.dataset.etiqueta);
                campo.value = atuais.join(', ');
                campo.dispatchEvent(new Event('input', { bubbles: true }));
            }
            b.classList.add('active');
        });
    });

    // Rascunho automático: se o login expirar ou o navegador fechar, o texto não se perde
    const chave = 'banco_ideias_rascunho_' + form.dataset.chave;
    const nomes = ['titulo', 'conteudo', 'etiquetas', 'referencia', 'categoria_id'];
    const lerCampos = function () {
        const v = {};
        nomes.forEach(function (n) { v[n] = form.elements[n].value; });
        return v;
    };
    let timer;
    form.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            try { localStorage.setItem(chave, JSON.stringify(lerCampos())); } catch (e) { /* sem armazenamento */ }
        }, 500);
    });

    try {
        const salvo = JSON.parse(localStorage.getItem(chave) || 'null');
        const atual = lerCampos();
        const diferente = salvo && nomes.some(function (n) { return (salvo[n] || '') !== (atual[n] || ''); });
        if (diferente && (salvo.titulo || salvo.conteudo)) {
            const aviso = document.getElementById('aviso-rascunho');
            aviso.classList.remove('d-none');
            aviso.querySelector('[data-rascunho=recuperar]').addEventListener('click', function () {
                nomes.forEach(function (n) { form.elements[n].value = salvo[n] || ''; });
                atualizarCategoria();
                aviso.remove();
            });
            aviso.querySelector('[data-rascunho=descartar]').addEventListener('click', function () {
                localStorage.removeItem(chave);
                aviso.remove();
            });
        }
    } catch (e) { /* sem armazenamento */ }
})();

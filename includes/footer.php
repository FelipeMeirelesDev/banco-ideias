</main>

<footer class="text-center text-muted small py-3">
    Banco de Ideias &middot; PHP + MySQL + Bootstrap
    <?php if (!empty($usuario)): ?>
        <span class="d-none d-md-inline">&middot; Dica: aperte <kbd>/</kbd> para buscar</span>
    <?php endif; ?>
</footer>

<?php if (!empty($usuario)): ?>
<!-- Formulário oculto usado pelos botões de ação (favoritar, arquivar, lixeira...) -->
<form id="form-acao" method="post" action="acoes.php" class="d-none">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao">
    <input type="hidden" name="id">
    <input type="hidden" name="voltar" value="<?= e(urlAtual()) ?>">
</form>

<!-- Confirmação para ações que não podem ser desfeitas -->
<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="modalConfirmarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header">
                <h2 class="modal-title h5" id="modalConfirmarTitulo"><i class="bi bi-exclamation-triangle text-danger"></i> Tem certeza?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body" id="confirmarTexto"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarBotao">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>

<?php
/**
 * ============================================================================
 * Rodapé Compartilhado da Área Administrativa
 * Arquivo: includes/admin_footer.php
 * ============================================================================
 */
?>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <span>Painel Administrativo — <strong>NovaStore</strong></span>
            <span>Valores exibidos exclusivamente em Real Brasileiro (R$)</span>
        </div>
    </footer>

    <!-- Modal Bootstrap 5: Confirmação de Ações Administrativas -->
    <div class="modal fade modal-nova" id="modalConfirmacaoNova" tabindex="-1" aria-labelledby="modalConfirmacaoTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="modalConfirmacaoTitulo">
                        <i class="bi bi-exclamation-triangle me-2 text-success"></i>Confirmar Ação
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <p id="modalConfirmacaoMensagem" class="mb-0 text-secondary">Deseja realmente continuar com esta ação?</p>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-nova btn-sm" id="modalConfirmacaoBtnConfirmar">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

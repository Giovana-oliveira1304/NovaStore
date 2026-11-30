<?php
/**
 * ============================================================================
 * Camada: HTML5 + Bootstrap 5 (Rodapé Compartilhado da Loja)
 * Arquivo: includes/footer.php
 * ============================================================================
 */
?>
    </main>

    <!-- Rodapé semântico -->
    <footer class="footer-nova">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="brand-mark" style="width:34px;height:34px;border-radius:9px;background:#16a34a;color:#fff;display:inline-flex;align-items:center;justify-content:center;">
                            <i class="bi bi-bag-check-fill"></i>
                        </span>
                        <span class="fs-4 fw-bold text-white">Nova<span style="color:#4ade80;">Store</span></span>
                    </div>
                    <p class="small text-secondary mb-3">
                        Mini-loja virtual moderna com seleção prática de produtos para o seu dia a dia, controle de estoque em tempo real e preços exclusivamente em Real Brasileiro (R$).
                    </p>
                    <div class="small text-secondary">
                        <i class="bi bi-geo-alt me-1 text-success"></i> Projeto Acadêmico — Programação Web
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <h6 class="mb-3">Navegação</h6>
                    <ul class="list-unstyled small d-grid gap-2">
                        <li><a href="index.php">Página Inicial</a></li>
                        <li><a href="index.php#produtos">Produtos em Destaque</a></li>
                        <li><a href="cart.php">Meu Carrinho</a></li>
                        <li><a href="orders.php">Meus Pedidos</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <h6 class="mb-3">Área do Cliente</h6>
                    <ul class="list-unstyled small d-grid gap-2">
                        <li><a href="login.php">Entrar na Conta</a></li>
                        <li><a href="register.php">Cadastrar-se</a></li>
                        <li><a href="checkout.php">Finalizar Pedido</a></li>
                        <li><a href="admin/index.php">Acesso Administrativo</a></li>
                    </ul>
                </div>

                <div class="col-lg-3">
                    <h6 class="mb-3">Atendimento e Informações</h6>
                    <ul class="list-unstyled small d-grid gap-2 text-secondary">
                        <li><i class="bi bi-envelope me-2 text-success"></i>contato@novastore.local</li>
                        <li><i class="bi bi-clock me-2 text-success"></i>Seg. a Sex., das 08h às 18h</li>
                        <li><i class="bi bi-cash-coin me-2 text-success"></i>Moeda oficial: Real (R$)</li>
                        <li><i class="bi bi-lock me-2 text-success"></i>Ambiente de pedidos simulados</li>
                    </ul>
                </div>
            </div>

            <hr class="footer-divider my-4">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-secondary">
                <span>&copy; <?= date('Y') ?> NovaStore. Todos os direitos reservados.</span>
                <span>Desenvolvido com HTML5, CSS3, Bootstrap 5, JavaScript, PHP e MySQL.</span>
            </div>
        </div>
    </footer>

    <!-- Modal Bootstrap 5: Confirmação de Ações -->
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

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <!-- JavaScript Personalizado da NovaStore -->
    <script src="assets/js/main.js"></script>
</body>
</html>

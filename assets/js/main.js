/**
 * ============================================================================
 * Camada: JavaScript (Validações, Máscaras, Modais Bootstrap 5 e DOM)
 * Arquivo: assets/js/main.js
 * Descrição:
 *   - Validação de formulários no navegador (obrigatórios, e-mail, CEP, senhas)
 *   - Máscaras de entrada (CEP 00000-000, preço em Real R$ e números inteiros)
 *   - Atualização dinâmica de quantidades e cálculo de subtotal/total em R$
 *   - Integração com Modais Bootstrap 5 (Visualização Rápida, Usuário e Confirmação)
 *   - Pré-visualização de imagem no cadastro/edição de produtos (Admin)
 * ============================================================================
 */

(function () {
    'use strict';

    /**
     * Formata um número para Real Brasileiro (R$ 179,90).
     * @param {number} valor
     * @returns {string}
     */
    function formatarMoedaBRL(valor) {
        const numero = Number.isFinite(valor) ? valor : 0;
        return 'R$ ' + numero.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    /**
     * Exibe uma mensagem temporária de feedback no topo do conteúdo principal.
     * @param {string} mensagem
     * @param {'success'|'danger'|'warning'|'info'} tipo
     */
    function mostrarFeedback(mensagem, tipo = 'info') {
        let container = document.getElementById('js-feedback-container');
        if (!container) {
            const main = document.querySelector('main');
            if (!main) return;
            container = document.createElement('div');
            container.id = 'js-feedback-container';
            container.className = 'container mt-3';
            main.prepend(container);
        }

        const alertEl = document.createElement('div');
        alertEl.className = `alert alert-${tipo} alert-dismissible fade show shadow-sm`;
        alertEl.setAttribute('role', 'alert');
        alertEl.innerHTML = `
            <span></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        `;
        alertEl.querySelector('span').textContent = mensagem;
        container.innerHTML = '';
        container.appendChild(alertEl);
    }

    /**
     * 1. Máscaras de entrada para CEP, preço em Real (BRL) e inteiros
     */
    function inicializarMascaras() {
        // Máscara de CEP: 00000-000
        document.querySelectorAll('input[data-mask="cep"]').forEach((input) => {
            const aplicarMascaraCep = () => {
                const digitos = input.value.replace(/\D/g, '').slice(0, 8);
                input.value = digitos.length > 5
                    ? `${digitos.slice(0, 5)}-${digitos.slice(5)}`
                    : digitos;
            };
            input.addEventListener('input', aplicarMascaraCep);
            if (input.value) aplicarMascaraCep();
        });

        // Máscara de Preço em Real Brasileiro: 179,90 / 1.250,00
        document.querySelectorAll('input[data-mask="brl"]').forEach((input) => {
            input.addEventListener('input', () => {
                const digitos = input.value.replace(/\D/g, '');
                if (!digitos) {
                    input.value = '';
                    return;
                }
                const valorCentavos = parseInt(digitos, 10) / 100;
                input.value = valorCentavos
                    .toFixed(2)
                    .replace('.', ',')
                    .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            });
        });

        // Máscara de números inteiros positivos (estoque / quantidade)
        document.querySelectorAll('input[data-mask="integer"]').forEach((input) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '');
            });
        });
    }

    /**
     * 2. Validação de formulários (campos obrigatórios, e-mail, CEP e senhas)
     */
    function inicializarValidacaoFormularios() {
        const formularios = document.querySelectorAll('form[data-validate="true"]');

        formularios.forEach((form) => {
            const validarParSenhas = () => {
                const senhaInput = form.querySelector('input[data-password-main="true"]');
                const confirmaInput = form.querySelector('input[data-password-confirm="true"]');
                if (!senhaInput || !confirmaInput) return true;

                const senha = senhaInput.value;
                const confirma = confirmaInput.value;
                const obrigatoria = senhaInput.hasAttribute('required') || senha.length > 0 || confirma.length > 0;

                senhaInput.setCustomValidity('');
                confirmaInput.setCustomValidity('');

                if (!obrigatoria) {
                    senhaInput.classList.remove('is-invalid');
                    confirmaInput.classList.remove('is-invalid');
                    return true;
                }

                const minLen = parseInt(senhaInput.getAttribute('minlength') || '6', 10);
                if (senha.length < minLen) {
                    senhaInput.setCustomValidity(`A senha deve conter pelo menos ${minLen} caracteres.`);
                    senhaInput.classList.add('is-invalid');
                    return false;
                }

                if (senha !== confirma) {
                    confirmaInput.setCustomValidity('As senhas informadas não conferem.');
                    confirmaInput.classList.add('is-invalid');
                    const feedbackEl = confirmaInput.parentElement?.querySelector('.invalid-feedback');
                    if (feedbackEl) {
                        feedbackEl.textContent = 'As senhas informadas não conferem.';
                    }
                    return false;
                }

                senhaInput.classList.remove('is-invalid');
                confirmaInput.classList.remove('is-invalid');
                return true;
            };

            const senhaMain = form.querySelector('input[data-password-main="true"]');
            const senhaConf = form.querySelector('input[data-password-confirm="true"]');
            senhaMain?.addEventListener('input', () => {
                if (senhaConf && senhaConf.value.length > 0) validarParSenhas();
            });
            senhaConf?.addEventListener('input', validarParSenhas);

            form.addEventListener('submit', (event) => {
                let valido = true;
                let primeiroInvalido = null;

                const campos = form.querySelectorAll('input, textarea, select');
                campos.forEach((campo) => {
                    campo.setCustomValidity('');
                    campo.classList.remove('is-invalid');
                });

                campos.forEach((campo) => {
                    if (campo.disabled || campo.type === 'hidden') return;

                    if (campo.hasAttribute('required') && campo.value.trim() === '') {
                        campo.setCustomValidity('Este campo é obrigatório.');
                        campo.classList.add('is-invalid');
                        valido = false;
                        if (!primeiroInvalido) primeiroInvalido = campo;
                    }

                    if (campo.type === 'email' && campo.value.trim() !== '') {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(campo.value.trim())) {
                            campo.setCustomValidity('Informe um endereço de e-mail válido.');
                            campo.classList.add('is-invalid');
                            valido = false;
                            if (!primeiroInvalido) primeiroInvalido = campo;
                        }
                    }

                    if (campo.dataset.mask === 'cep' && campo.value.trim() !== '') {
                        if (!/^\d{5}-\d{3}$/.test(campo.value.trim())) {
                            campo.setCustomValidity('Informe um CEP válido no formato 00000-000.');
                            campo.classList.add('is-invalid');
                            valido = false;
                            if (!primeiroInvalido) primeiroInvalido = campo;
                        }
                    }

                    const minLen = campo.getAttribute('minlength');
                    if (minLen && campo.value.trim().length > 0 && campo.value.length < parseInt(minLen, 10)) {
                        campo.setCustomValidity(`Informe pelo menos ${minLen} caracteres.`);
                        campo.classList.add('is-invalid');
                        valido = false;
                        if (!primeiroInvalido) primeiroInvalido = campo;
                    }
                });

                if (!validarParSenhas()) {
                    valido = false;
                    if (!primeiroInvalido) {
                        primeiroInvalido = form.querySelector('.is-invalid');
                    }
                }

                // Validação de preço em BRL no painel administrativo
                const precoInput = form.querySelector('input[data-brl-price="true"]');
                if (precoInput && precoInput.value.trim() !== '') {
                    let normalizado = precoInput.value
                        .replace(/R\$/gi, '')
                        .replace(/\s+/g, '');
                    if (normalizado.includes(',')) {
                        normalizado = normalizado.replace(/\./g, '').replace(',', '.');
                    }
                    const precoNumero = Number(normalizado);
                    if (!Number.isFinite(precoNumero) || precoNumero <= 0) {
                        precoInput.setCustomValidity('Informe um preço válido maior que R$ 0,00.');
                        precoInput.classList.add('is-invalid');
                        valido = false;
                        if (!primeiroInvalido) primeiroInvalido = precoInput;
                    }
                }

                if (!valido || !form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                    form.classList.add('was-validated');
                    if (primeiroInvalido) {
                        primeiroInvalido.focus();
                    }
                    mostrarFeedback('Verifique os campos destacados antes de continuar.', 'warning');
                }
            });

            form.querySelectorAll('input, textarea, select').forEach((campo) => {
                campo.addEventListener('input', () => {
                    if (campo.dataset.passwordMain !== 'true' && campo.dataset.passwordConfirm !== 'true') {
                        campo.setCustomValidity('');
                        campo.classList.remove('is-invalid');
                    }
                });
            });
        });
    }

    /**
     * 3. Carrinho dinâmico: botões +/- e recálculo automático de subtotal e total em R$
     */
    function inicializarCarrinhoDinamico() {
        const tabelaCarrinho = document.getElementById('cart-table');
        if (!tabelaCarrinho) return;

        const recalcularTotais = () => {
            let totalGeral = 0;
            let totalUnidades = 0;

            const linhas = tabelaCarrinho.querySelectorAll('tr[data-cart-item="true"]');
            linhas.forEach((linha) => {
                const precoUnitario = parseFloat(linha.dataset.unitPrice || '0');
                const estoqueMax = parseInt(linha.dataset.maxStock || '1', 10);
                const inputQtd = linha.querySelector('.cart-qty-input');
                const subtotalEl = linha.querySelector('.cart-item-subtotal');

                if (!inputQtd) return;

                let qtd = parseInt(inputQtd.value, 10);
                if (Number.isNaN(qtd) || qtd < 1) {
                    qtd = 1;
                    inputQtd.value = '1';
                } else if (qtd > estoqueMax) {
                    qtd = estoqueMax;
                    inputQtd.value = String(estoqueMax);
                    mostrarFeedback(`Quantidade máxima disponível em estoque para este item: ${estoqueMax}.`, 'warning');
                }

                const subtotal = precoUnitario * qtd;
                totalGeral += subtotal;
                totalUnidades += qtd;

                if (subtotalEl) {
                    subtotalEl.textContent = formatarMoedaBRL(subtotal);
                }
            });

            const resumoSubtotal = document.getElementById('cart-summary-subtotal');
            const resumoTotal = document.getElementById('cart-summary-total');
            const resumoUnidades = document.getElementById('cart-summary-units');

            if (resumoSubtotal) resumoSubtotal.textContent = formatarMoedaBRL(totalGeral);
            if (resumoTotal) resumoTotal.textContent = formatarMoedaBRL(totalGeral);
            if (resumoUnidades) resumoUnidades.textContent = String(totalUnidades);

            const avisoPendente = document.getElementById('cart-unsaved-notice');
            if (avisoPendente) {
                avisoPendente.classList.remove('d-none');
            }
        };

        tabelaCarrinho.querySelectorAll('.btn-qty-minus').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement?.querySelector('.cart-qty-input');
                if (!input) return;
                const atual = parseInt(input.value, 10) || 1;
                if (atual > 1) {
                    input.value = String(atual - 1);
                    recalcularTotais();
                }
            });
        });

        tabelaCarrinho.querySelectorAll('.btn-qty-plus').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement?.querySelector('.cart-qty-input');
                if (!input) return;
                const atual = parseInt(input.value, 10) || 1;
                const max = parseInt(input.getAttribute('max') || '99', 10);
                if (atual < max) {
                    input.value = String(atual + 1);
                    recalcularTotais();
                } else {
                    mostrarFeedback(`Limite de estoque atingido (${max} unidades disponíveis).`, 'warning');
                }
            });
        });

        tabelaCarrinho.querySelectorAll('.cart-qty-input').forEach((input) => {
            input.addEventListener('change', recalcularTotais);
            input.addEventListener('input', recalcularTotais);
        });
    }

    /**
     * 4. Seletor de quantidade na página individual do produto
     */
    function inicializarSeletorQuantidadeProduto() {
        const container = document.getElementById('product-qty-selector');
        if (!container) return;

        const input = container.querySelector('input[name="quantity"]');
        const btnMinus = container.querySelector('.btn-prod-minus');
        const btnPlus = container.querySelector('.btn-prod-plus');

        if (!input) return;
        const max = parseInt(input.getAttribute('max') || '1', 10);

        btnMinus?.addEventListener('click', () => {
            const atual = parseInt(input.value, 10) || 1;
            if (atual > 1) input.value = String(atual - 1);
        });

        btnPlus?.addEventListener('click', () => {
            const atual = parseInt(input.value, 10) || 1;
            if (atual < max) {
                input.value = String(atual + 1);
            } else {
                mostrarFeedback(`Temos apenas ${max} unidade(s) deste produto em estoque.`, 'warning');
            }
        });
    }

    /**
     * 5. Modal Bootstrap 5: Visualização Rápida de Produto (index.php)
     */
    function inicializarModalProdutoRapido() {
        const modalEl = document.getElementById('modalProdutoRapido');
        if (!modalEl) return;

        modalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const id = trigger.getAttribute('data-product-id') || '';
            const name = trigger.getAttribute('data-product-name') || '';
            const description = trigger.getAttribute('data-product-description') || '';
            const price = trigger.getAttribute('data-product-price') || '';
            const stock = parseInt(trigger.getAttribute('data-product-stock') || '0', 10);
            const image = trigger.getAttribute('data-product-image') || 'assets/images/placeholder-product.svg';

            const imgEl = document.getElementById('qv-product-image');
            const nameEl = document.getElementById('qv-product-name');
            const descEl = document.getElementById('qv-product-description');
            const priceEl = document.getElementById('qv-product-price');
            const badgeEl = document.getElementById('qv-product-stock-badge');
            const idInput = document.getElementById('qv-product-id');
            const qtyInput = document.getElementById('qv-product-qty');
            const submitBtn = document.getElementById('qv-submit-btn');
            const linkEl = document.getElementById('qv-product-link');

            if (imgEl) {
                imgEl.src = image;
                imgEl.alt = name;
            }
            if (nameEl) nameEl.textContent = name;
            if (descEl) descEl.textContent = description;
            if (priceEl) priceEl.textContent = price;
            if (idInput) idInput.value = id;
            if (linkEl) linkEl.href = `product.php?id=${encodeURIComponent(id)}`;

            if (badgeEl) {
                if (stock <= 0) {
                    badgeEl.className = 'badge bg-dark text-white px-3 py-2 rounded-pill mb-2';
                    badgeEl.textContent = 'Produto Esgotado';
                } else {
                    badgeEl.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2';
                    badgeEl.textContent = `Disponível — ${stock} unidade(s) em estoque`;
                }
            }

            if (qtyInput) {
                qtyInput.value = stock > 0 ? '1' : '0';
                qtyInput.max = String(Math.max(1, stock));
                qtyInput.disabled = stock <= 0;
            }
            if (submitBtn) {
                submitBtn.disabled = stock <= 0;
                submitBtn.innerHTML = stock > 0
                    ? '<i class="bi bi-cart-plus me-1"></i>Adicionar ao Carrinho'
                    : '<i class="bi bi-x-circle me-1"></i>Indisponível';
            }
        });
    }

    /**
     * 6. Modal Bootstrap 5: Cadastro e Edição de Usuários (admin/users.php)
     */
    function inicializarModalUsuarioAdmin() {
        const modalEl = document.getElementById('modalUsuario');
        if (!modalEl) return;

        const form = document.getElementById('form-usuario-admin');
        const titulo = document.getElementById('modalUsuarioTitulo');
        const actionInput = document.getElementById('user-form-action');
        const idInput = document.getElementById('user-form-id');
        const nameInput = document.getElementById('user-form-name');
        const emailInput = document.getElementById('user-form-email');
        const roleSelect = document.getElementById('user-form-role');
        const roleNote = document.getElementById('user-form-role-note');
        const passInput = document.getElementById('user-form-password');
        const passConfirm = document.getElementById('user-form-password-confirm');
        const passOptional = document.getElementById('user-form-password-optional');
        const submitBtn = document.getElementById('user-form-submit');

        modalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger || !form) return;

            form.classList.remove('was-validated');
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

            const mode = trigger.getAttribute('data-mode') || 'create';

            if (mode === 'edit') {
                const isSelf = trigger.getAttribute('data-is-self') === '1';
                if (titulo) titulo.textContent = 'Editar Usuário';
                if (actionInput) actionInput.value = 'update';
                if (idInput) idInput.value = trigger.getAttribute('data-user-id') || '';
                if (nameInput) nameInput.value = trigger.getAttribute('data-user-name') || '';
                if (emailInput) emailInput.value = trigger.getAttribute('data-user-email') || '';
                if (roleSelect) {
                    roleSelect.value = trigger.getAttribute('data-user-role') || 'cliente';
                    const clienteOpt = roleSelect.querySelector('option[value="cliente"]');
                    if (clienteOpt) clienteOpt.disabled = isSelf;
                }
                roleNote?.classList.toggle('d-none', !isSelf);
                if (passInput) {
                    passInput.value = '';
                    passInput.removeAttribute('required');
                }
                if (passConfirm) {
                    passConfirm.value = '';
                    passConfirm.removeAttribute('required');
                }
                passOptional?.classList.remove('d-none');
                if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Salvar Alterações';
            } else {
                if (titulo) titulo.textContent = 'Novo Usuário';
                if (actionInput) actionInput.value = 'create';
                if (idInput) idInput.value = '';
                if (nameInput) nameInput.value = '';
                if (emailInput) emailInput.value = '';
                if (roleSelect) {
                    roleSelect.value = 'cliente';
                    const clienteOpt = roleSelect.querySelector('option[value="cliente"]');
                    if (clienteOpt) clienteOpt.disabled = false;
                }
                roleNote?.classList.add('d-none');
                if (passInput) {
                    passInput.value = '';
                    passInput.setAttribute('required', 'required');
                }
                if (passConfirm) {
                    passConfirm.value = '';
                    passConfirm.setAttribute('required', 'required');
                }
                passOptional?.classList.add('d-none');
                if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-person-plus me-1"></i>Cadastrar Usuário';
            }
        });
    }

    /**
     * 7. Modal Bootstrap 5: Confirmação de ações destrutivas (substitui window.confirm)
     */
    function inicializarConfirmacoes() {
        const modalEl = document.getElementById('modalConfirmacaoNova');
        const msgEl = document.getElementById('modalConfirmacaoMensagem');
        const btnConfirmar = document.getElementById('modalConfirmacaoBtnConfirmar');
        let formPendente = null;

        const abrirModalConfirmacao = (form, mensagem) => {
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                formPendente = form;
                if (msgEl) msgEl.textContent = mensagem;
                const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            } else if (window.confirm(mensagem)) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        };

        btnConfirmar?.addEventListener('click', () => {
            if (!formPendente) return;
            const formParaEnviar = formPendente;
            formPendente = null;
            formParaEnviar.dataset.confirmed = 'true';
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            formParaEnviar.submit();
        });

        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    form.dataset.confirmed = '';
                    return;
                }
                event.preventDefault();
                const mensagem = form.getAttribute('data-confirm') || 'Deseja realmente continuar?';
                abrirModalConfirmacao(form, mensagem);
            });
        });

        // Confirmação via modal ao cancelar pedido em admin/orders.php
        document.querySelectorAll('form[data-order-status-form="true"]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    form.dataset.confirmed = '';
                    return;
                }
                const select = form.querySelector('select[name="status"]');
                if (select && select.value === 'cancelado') {
                    event.preventDefault();
                    abrirModalConfirmacao(
                        form,
                        'Confirmar o cancelamento deste pedido? Os itens serão devolvidos automaticamente ao estoque e o pedido não poderá ser reaberto.'
                    );
                }
            });
        });
    }

    /**
     * 8. Pré-visualização de imagem no formulário administrativo de produtos
     */
    function inicializarPreviewImagemAdmin() {
        const fileInput = document.getElementById('image_file');
        const selectInput = document.getElementById('existing_image');
        const previewImg = document.getElementById('product-image-preview');
        if (!previewImg) return;

        fileInput?.addEventListener('change', () => {
            const arquivo = fileInput.files && fileInput.files[0];
            if (!arquivo) return;
            const leitor = new FileReader();
            leitor.onload = (e) => {
                if (typeof e.target?.result === 'string') {
                    previewImg.src = e.target.result;
                }
            };
            leitor.readAsDataURL(arquivo);
        });

        selectInput?.addEventListener('change', () => {
            if (selectInput.value) {
                previewImg.src = '../' + selectInput.value;
            }
        });
    }

    /**
     * 9. Fechamento automático suave de alertas informativos/sucesso após 6 segundos
     */
    function inicializarAutoDismissAlertas() {
        const alertas = document.querySelectorAll('.alert[data-auto-dismiss="true"]');
        alertas.forEach((alerta) => {
            window.setTimeout(() => {
                if (window.bootstrap && window.bootstrap.Alert) {
                    const inst = window.bootstrap.Alert.getOrCreateInstance(alerta);
                    inst.close();
                } else {
                    alerta.remove();
                }
            }, 6000);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        inicializarMascaras();
        inicializarValidacaoFormularios();
        inicializarCarrinhoDinamico();
        inicializarSeletorQuantidadeProduto();
        inicializarModalProdutoRapido();
        inicializarModalUsuarioAdmin();
        inicializarConfirmacoes();
        inicializarPreviewImagemAdmin();
        inicializarAutoDismissAlertas();
    });
})();

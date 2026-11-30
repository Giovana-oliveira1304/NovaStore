# NovaStore — Mini-Loja Virtual

A **NovaStore** é uma mini-loja virtual completa desenvolvida como projeto acadêmico de **Programação Web**. O sistema foi construído com foco em código limpo, seguro, responsivo e fácil de apresentar, integrando catálogo de produtos, busca, visualização rápida em modal, cadastro e autenticação de clientes, carrinho de compras dinâmico, checkout simulado transacional, histórico de pedidos e painel administrativo com CRUD completo de produtos, usuários e gestão de pedidos.

Todo o sistema trabalha exclusivamente em **Real Brasileiro (`R$`)** e utiliza imagens armazenadas localmente em `assets/images/`.

---

## Tecnologias Utilizadas (Organização em 5 Camadas)

O código foi estruturado para facilitar a apresentação individual de cada camada tecnológica:

1. **HTML5** — Estrutura semântica (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>`), formulários de cadastro e tabelas de exibição nas páginas da loja e do painel administrativo.
2. **CSS3** — Estilização personalizada em [`assets/css/style.css`](assets/css/style.css) com fundo branco, detalhes em preto, verde como cor principal de destaque, cards com sombras discretas e transições suaves.
3. **Bootstrap 5** — Grid e Flexbox responsivos, navbar colapsável, cards de produtos (`.card`), modais funcionais (visualização rápida de produto, cadastro/edição de usuário e confirmação de ações), tabelas, badges, alertas e botões utilitários.
4. **JavaScript** — Validação de formulários no front-end (campos obrigatórios, e-mail, CEP, senha e confirmação), máscaras de entrada (CEP `00000-000`, preço em Real e números inteiros), manipulação dinâmica do DOM, cálculo automático de subtotal/total do carrinho em `R$`, controle dos modais Bootstrap 5 e pré-visualização de imagem em [`assets/js/main.js`](assets/js/main.js).
5. **PHP e MySQL (PDO)** — Backend modular com CRUD completo de produtos e usuários, sessões (`$_SESSION`), `password_hash`/`password_verify`, prepared statements PDO, proteção contra SQL Injection, XSS e CSRF, e transações PDO no checkout e cancelamento de pedidos.

---

## Produtos Iniciais Cadastrados

Ao importar [`db/schema.sql`](db/schema.sql), os 4 produtos obrigatórios são inseridos automaticamente:

| Produto | Preço (R$) | Estoque Inicial | Imagem Local |
| :--- | :---: | :---: | :--- |
| Fone Bluetooth Pro | R$ 179,90 | 15 | `assets/images/fone-bluetooth-pro.jpg` |
| Garrafa Térmica 500ml | R$ 79,90 | 25 | `assets/images/garrafa-termica-500ml.jpg` |
| Mochila Casual | R$ 129,90 | 12 | `assets/images/mochila-casual.jpg` |
| Relógio Digital Smart | R$ 149,90 | 10 | `assets/images/relogio-digital-smart.jpg` |

---

## Estrutura das Pastas

```text
mini_loja/
├── admin/           # Painel administrativo protegido (dashboard, CRUD produtos, CRUD usuários, pedidos, setup)
├── assets/
│   ├── css/         # style.css (identidade visual NovaStore)
│   ├── images/      # Fotografias locais dos produtos e placeholder SVG
│   └── js/          # main.js (validações, máscaras, carrinho dinâmico e modais)
├── config/          # database.php (conexão PDO com MySQL)
├── db/              # schema.sql (criação do banco mini_loja e carga inicial)
├── includes/        # header, footer, admin_header, admin_footer, auth e functions
├── tests/           # run_tests.php (testes automatizados via PHP CLI)
├── index.php        # Vitrine principal, pesquisa e modal de visualização rápida
├── product.php      # Detalhes de um produto específico
├── register.php     # Cadastro de clientes
├── login.php        # Autenticação de clientes e administradores
├── logout.php       # Encerramento seguro da sessão
├── cart.php         # Carrinho de compras
├── checkout.php     # Finalização de pedido simulada (CEP + transação PDO)
├── orders.php       # Histórico de pedidos do cliente
├── SAD.md           # Documento de Arquitetura de Software completo
└── README.md        # Este guia de instalação e uso
```

---

## Requisitos para Execução

- **XAMPP** (PHP 8.1+ + Apache + MariaDB/MySQL)
- Navegador web atualizado (Google Chrome, Microsoft Edge ou Firefox)
- **Git** (opcional, para versionamento e publicação no GitHub)

---

## Passo a Passo de Instalação no XAMPP

### 1. Instalar o XAMPP
1. Acesse [https://www.apachefriends.org/](https://www.apachefriends.org/) e baixe o instalador do XAMPP.
2. Execute o instalador mantendo **Apache**, **MySQL**, **PHP** e **phpMyAdmin** selecionados (caminho padrão no Windows: `C:\xampp`).

### 2. Colocar o Projeto no `htdocs`
Certifique-se de que a pasta `mini_loja` esteja em:

```text
C:\xampp\htdocs\mini_loja
```

### 3. Iniciar Apache e MySQL
1. Abra o **XAMPP Control Panel**.
2. Clique em **Start** ao lado de **Apache** e **MySQL**.
3. Aguarde ambos ficarem destacados em verde.

### 4. Importar o Banco de Dados (`db/schema.sql`)
1. Acesse no navegador: `http://localhost/phpmyadmin`
2. Clique na aba **Importar** (*Import*).
3. Selecione o arquivo `C:\xampp\htdocs\mini_loja\db\schema.sql`.
4. Clique em **Importar** (*Executar*).
5. Confirme no menu lateral que o banco **`mini_loja`** foi criado com as tabelas `users`, `products`, `orders` e `order_items` e os 4 produtos iniciais.

### 5. Configurar a Conexão (Opcional)
O arquivo [`config/database.php`](config/database.php) já vem configurado para o padrão do XAMPP (`127.0.0.1:3306`, banco `mini_loja`, usuário `root`, senha vazia). Caso seu MySQL use senha diferente, ajuste as constantes em `config/database.php`.

### 6. Cadastrar a Primeira Conta Administradora (Procedimento Seguro)
1. Acesse no navegador: `http://localhost/mini_loja/admin/setup_admin.php`
2. Preencha nome, e-mail administrativo e uma senha forte (mínimo de 8 caracteres).
3. Clique em **Criar Conta Administradora**.
4. Após o cadastro, a página `admin/setup_admin.php` é bloqueada automaticamente (HTTP 403).

---

## Como Acessar o Sistema

- **Loja (Página Inicial):** `http://localhost/mini_loja/`
- **Cadastro de Cliente:** `http://localhost/mini_loja/register.php`
- **Login:** `http://localhost/mini_loja/login.php`
- **Carrinho:** `http://localhost/mini_loja/cart.php`
- **Meus Pedidos:** `http://localhost/mini_loja/orders.php`
- **Painel Administrativo:** `http://localhost/mini_loja/admin/index.php`

---

## Como Testar as Funcionalidades

### Testes Manuais Recomendados
1. **Vitrine, Pesquisa e Modal Rápido:** abra `index.php`, confira os 4 produtos com fotografias locais e preços em `R$`, clique no ícone de olho para testar o modal Bootstrap 5 de visualização rápida e teste a pesquisa.
2. **Página do Produto:** clique em um produto (`product.php?id=1`), verifique descrição, estoque e seletor de quantidade.
3. **Carrinho Dinâmico e Modal de Confirmação:** adicione produtos em `cart.php`, teste os botões `−` e `+`, clique em **Salvar Quantidades** e teste **Limpar Carrinho** (confirmação via modal Bootstrap 5).
4. **Cadastro e Login:** cadastre um cliente em `register.php`, teste a validação de senhas divergentes e faça logout/login.
5. **Proteção Administrativa:** logado como **cliente comum**, tente acessar `http://localhost/mini_loja/admin/index.php` e confirme o bloqueio com redirecionamento.
6. **Checkout com Máscara de CEP e Estoque:** finalize um pedido em `checkout.php` (observe a máscara `00000-000` no CEP), confira o pedido em `orders.php` e a baixa de estoque na loja.
7. **CRUD de Produtos (Admin):** em `admin/products.php` e `admin/product_form.php`, teste máscara de preço em `R$`, cadastro, edição, ajuste de estoque, ativação/desativação e exclusão (via modal).
8. **CRUD de Usuários (Admin):** em `admin/users.php`, teste pesquisa, **Novo Usuário** (modal), **Editar** (modal com alteração opcional de senha) e **Excluir** (modal com bloqueio de auto-exclusão e usuários com pedidos).
9. **Gestão e Cancelamento de Pedidos (Admin):** em `admin/orders.php`, filtre pedidos, altere o status e teste o cancelamento (confirmação via modal + devolução automática ao estoque).

### Testes Automatizados via PHP CLI (XAMPP)
Com o MySQL ligado e o banco `mini_loja` importado, execute no PowerShell:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\mini_loja\tests\run_tests.php
```

---

## Como Publicar no GitHub

```bash
git init
git add .
git commit -m "Versão final completa da NovaStore (Mini-Loja Virtual)"
git branch -M main
git remote add origin https://github.com/SEU-USUARIO/novastore-mini-loja.git
git push -u origin main
```

Após a publicação, insira o link real do repositório na seção **3.7** de [`SAD.md`](SAD.md).

# Documento de Arquitetura de Software (SAD) — NovaStore

**Projeto:** NovaStore (Mini-Loja Virtual)  
**Disciplina:** Programação Web  
**Stack Tecnológica:** HTML5, CSS3, Bootstrap 5, JavaScript, PHP, MySQL (PDO), Apache (XAMPP), Git e GitHub  
**Moeda Oficial:** Real Brasileiro (`R$`)

---

## 3.1 Visão Geral do Sistema

### Escopo da Mini-Loja
A **NovaStore** é uma aplicação web completa de comércio eletrônico (mini-loja virtual) voltada para a comercialização de produtos variados de uso cotidiano (como fones de ouvido, garrafas térmicas, mochilas e relógios digitais). O sistema contempla todo o fluxo essencial de uma loja virtual:

- Vitrine pública responsiva com cards Bootstrap 5, pesquisa de produtos, visualização rápida em modal e página de detalhes individuais;
- Cadastro e autenticação segura de clientes com controle de sessão (`$_SESSION`);
- Carrinho de compras dinâmico com cálculo automático de subtotal e total exclusivamente em Real Brasileiro (`R$`);
- Finalização de pedido simulada (sem cobrança bancária real), com validação e máscara de CEP, integrada ao MySQL com verificação e baixa atômica de estoque;
- Histórico de pedidos do cliente;
- Painel administrativo protegido por perfil para CRUD completo de produtos, CRUD completo de usuários, controle de estoque e gestão/cancelamento de pedidos.

### Público-Alvo
1. **Clientes finais (visitantes e usuários cadastrados):** pessoas interessadas em pesquisar, visualizar e adquirir produtos de tecnologia e acessórios do dia a dia de forma rápida e intuitiva em celulares, tablets ou computadores.
2. **Administradores da loja:** responsáveis pelo cadastro e atualização de produtos, controle de disponibilidade e estoque, gerenciamento de usuários cadastrados e acompanhamento/atualização dos pedidos realizados.

### Proposta de Valor
Oferecer uma experiência de compra limpa, responsiva e confiável — com identidade visual moderna em branco, preto e verde — aliada a uma arquitetura web clara, segura e de fácil manutenção, utilizando tecnologias clássicas e consolidadas no desenvolvimento web (Apache + PHP + MySQL/PDO).

---

## 3.2 Requisitos Funcionais e Não-Funcionais

### Requisitos Funcionais (RF)

| Código | Requisito Funcional |
| :--- | :--- |
| **RF01** | Exibir catálogo de produtos ativos na página inicial (`index.php`) usando cards Bootstrap 5 com fotografia local, nome, descrição resumida, preço em Real Brasileiro (`R$`), situação de estoque, modal de visualização rápida e botão para adicionar ao carrinho. |
| **RF02** | Permitir a pesquisa de produtos por nome ou descrição através da barra de busca no cabeçalho (`GET index.php?busca=...`). |
| **RF03** | Exibir página individual do produto (`product.php?id=...`) com imagem ampliada, descrição completa, estoque disponível, seletor de quantidade e produtos relacionados. |
| **RF04** | Permitir o cadastro de novos clientes (`register.php`) com validação no front-end e back-end, e-mail único, confirmação de senha e geração de hash de senha via `password_hash()`. |
| **RF05** | Permitir autenticação de clientes e administradores (`login.php`) utilizando `password_verify()` e criação de sessão segura, além de encerramento de sessão (`logout.php`) via `POST` com validação CSRF. |
| **RF06** | Gerenciar o carrinho de compras em sessão (`cart.php`), permitindo adicionar produtos, alterar quantidades, remover itens individuais, esvaziar o carrinho (com confirmação via modal Bootstrap 5) e visualizar subtotal e total em `R$`. |
| **RF07** | Validar a disponibilidade em estoque antes de adicionar/atualizar itens no carrinho e no momento da finalização do pedido. |
| **RF08** | Permitir que clientes autenticados finalizem pedidos simulados (`checkout.php`) informando CEP com máscara, endereço e forma de pagamento simulada, registrando `orders` e `order_items` no MySQL e debitando o estoque de forma transacional. |
| **RF09** | Permitir que clientes consultem o histórico completo de seus pedidos (`orders.php`), com data, status, endereço de entrega, método simulado, itens e total em `R$`. |
| **RF10** | Disponibilizar procedimento seguro de cadastro inicial do primeiro administrador (`admin/setup_admin.php`), bloqueado automaticamente (HTTP 403) assim que existir ao menos um administrador no banco. |
| **RF11** | Disponibilizar painel administrativo (`admin/index.php`) restrito ao perfil `admin`, apresentando indicadores de faturamento simulado, pedidos, produtos, usuários e alertas de estoque baixo. |
| **RF12** | Permitir ao administrador realizar CRUD completo de produtos (`admin/products.php` e `admin/product_form.php`): listar, cadastrar, editar, ajustar estoque, ativar/desativar e excluir com segurança, incluindo envio ou seleção de imagens locais em `assets/images/`. |
| **RF13** | Permitir ao administrador realizar CRUD completo de usuários (`admin/users.php`): listar, pesquisar, cadastrar, editar dados/perfil/senha (via modal Bootstrap 5) e excluir com proteção contra exclusão da própria conta, do último administrador ou de usuários com pedidos vinculados. |
| **RF14** | Permitir ao administrador listar e filtrar pedidos e atualizar seu status (`admin/orders.php`), com confirmação via modal e devolução automática dos itens ao estoque em transação caso o pedido seja cancelado. |

### Requisitos Não-Funcionais (RNF)

| Código | Requisito Não-Funcional |
| :--- | :--- |
| **RNF01** | **Responsividade:** Interface adaptável a celulares, tablets e computadores utilizando Grid, Flexbox, Navbar colapsável, Cards e Modais do Bootstrap 5 combinados a media queries CSS3. |
| **RNF02** | **Identidade Visual:** Layout profissional com fundo branco, detalhes em preto, verde (`#16a34a`) como cor principal de destaque e botões verdes, sem uso de rosa ou roxo. |
| **RNF03** | **Padronização Monetária:** Todos os valores são armazenados como `DECIMAL(10,2)` no banco e exibidos exclusivamente em Real Brasileiro (`R$ 179,90`) via `formatar_moeda()` (PHP) e `formatarMoedaBRL()` (JS). |
| **RNF04** | **Validação e Máscaras no Front-End:** Validação de campos obrigatórios, e-mail, CEP, confirmação de senha e máscaras de entrada (CEP `00000-000`, preço em Real e números inteiros) em `assets/js/main.js`. |
| **RNF05** | **Segurança de Senhas:** Senhas nunca são armazenadas em texto puro, utilizando exclusivamente hash de senha gerado com `password_hash()` e verificação via `password_verify()`. |
| **RNF06** | **Proteção contra SQL Injection:** Todas as consultas SQL com dados externos utilizam PDO com prepared statements nativos (`PDO::ATTR_EMULATE_PREPARES => false`). |
| **RNF07** | **Proteção contra XSS e CSRF:** Todo conteúdo dinâmico renderizado em HTML é escapado via `htmlspecialchars()` (`e()`), e todos os formulários `POST` validam token CSRF armazenado na sessão. |
| **RNF08** | **Controle de Acesso:** Rotas administrativas exigem autenticação e perfil `admin` (`exigir_admin()`), bloqueando visitantes e clientes comuns. |
| **RNF09** | **Consistência Transacional:** A finalização de pedidos e o cancelamento administrativo utilizam transações PDO (`beginTransaction`, `FOR UPDATE`, `commit`, `rollBack`) para garantir integridade de dados e estoque. |
| **RNF10** | **Compatibilidade Local e Manutenibilidade:** Compatível com ambiente XAMPP (Apache + PHP 8+ + MariaDB/MySQL), imagens locais em `assets/images/` e código organizado nas cinco camadas tecnológicas. |

---

## 3.3 Arquitetura de Software

A NovaStore adota a **Arquitetura Cliente-Servidor** em camadas, executada localmente em ambiente **XAMPP**:

```mermaid
flowchart LR
    A["Navegador Web (Cliente)\nHTML5 + CSS3 + Bootstrap 5 + JavaScript"] -- "Requisições HTTP (GET / POST + Cookie de Sessão)" --> B["Servidor Web Apache\n(XAMPP)"]
    B -- "Encaminha scripts .php" --> C["Interpretador PHP\nRegras de Negócio, Sessão, Auth, CSRF e PDO"]
    C -- "Consultas SQL Preparadas e Transações" --> D["Banco de Dados MySQL / MariaDB\n(mini_loja)"]
    D -- "Registros / Resultado das Transações" --> C
    C -- "HTML5 Renderizado + Redirecionamentos" --> B
    B -- "Resposta HTTP + Assets Locais (CSS, JS, Imagens)" --> A
```

### Componentes e Funcionamento da Comunicação

1. **Navegador (Cliente):**
   - Renderiza páginas semânticas em **HTML5** estilizadas com **Bootstrap 5** (Grid, Flexbox, Navbar, Cards, Modais, Tabelas e Botões utilitários) e **CSS3** (`assets/css/style.css`).
   - Executa o **JavaScript** (`assets/js/main.js`) para aplicar máscaras de entrada, validar formulários antes do envio, atualizar dinamicamente subtotais/totais do carrinho em `R$`, controlar os modais Bootstrap 5 e pré-visualizar imagens no admin.
   - Envia requisições `GET` (leitura/pesquisa/navegação) e `POST` (alterações de estado protegidas por CSRF) ao servidor Apache, enviando o cookie de sessão `PHPSESSID` com flags `HttpOnly` e `SameSite=Lax`.

2. **Apache (Servidor Web):**
   - Recebe as requisições HTTP na porta padrão (80), entrega diretamente arquivos estáticos (`assets/css/`, `assets/js/`, `assets/images/`) e delega os scripts `.php` ao módulo interpretador PHP.

3. **PHP (Camada de Aplicação / Backend):**
   - Centraliza a conexão PDO (`config/database.php`), funções auxiliares e moeda BRL (`includes/functions.php`), controle de sessão e permissões (`includes/auth.php`) e templates reutilizáveis (`includes/header.php`, `includes/footer.php`, `includes/admin_header.php`, `includes/admin_footer.php`).
   - Valida tokens CSRF e dados recebidos no servidor, aplica regras de negócio (como checagem de estoque, integridade referencial e transações) e responde com HTML5 renderizado ou redirecionamento HTTP (*Post/Redirect/Get*).

4. **MySQL / MariaDB (Camada de Persistência):**
   - Persiste usuários, produtos, pedidos e itens no banco `mini_loja` usando motor `InnoDB` para suporte a chaves estrangeiras e transações ACID.

---

## 3.4 Modelagem do Banco de Dados

### Diagrama Entidade-Relacionamento (DER)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : realiza
    ORDERS ||--|{ ORDER_ITEMS : contem
    PRODUCTS ||--o{ ORDER_ITEMS : compoe

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        timestamp created_at
    }

    PRODUCTS {
        int id PK
        varchar name
        text description
        decimal price
        int stock
        varchar image
        enum status
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        int id PK
        int user_id FK
        decimal total
        enum status
        varchar shipping_address
        varchar payment_method
        timestamp created_at
    }

    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        decimal unit_price
        decimal subtotal
    }
```

### Descrição das Entidades e Relacionamentos

- **`users`:** Armazena clientes (`role = 'cliente'`) e administradores (`role = 'admin'`). O campo `email` possui índice único (`uk_users_email`) e `password_hash` armazena apenas o hash de senha gerado por `password_hash()`.
- **`products`:** Armazena os produtos do catálogo, com preço em `DECIMAL(10,2)`, estoque (`INT UNSIGNED`), caminho da imagem local em `assets/images/` e situação (`ativo` ou `inativo`).
- **`orders`:** Registra os pedidos realizados pelos clientes, contendo chave estrangeira para `users(id)` (`ON DELETE RESTRICT`), valor total (`DECIMAL(10,2)`), status, endereço/CEP de entrega e método simulado.
- **`order_items`:** Armazena os itens de cada pedido, ligando `orders(id)` (`ON DELETE CASCADE`) e `products(id)` (`ON DELETE RESTRICT`), registrando quantidade, preço unitário da época da compra (`unit_price`) e `subtotal`.

### Modelo Físico SQL

O script completo está disponível em [`db/schema.sql`](db/schema.sql), contendo a criação do banco `mini_loja`, das quatro tabelas, índices, chaves estrangeiras e o comando condicional de carga inicial (`INSERT INTO products ... WHERE NOT EXISTS`) dos quatro produtos iniciais (`Fone Bluetooth Pro` — R$ 179,90; `Garrafa Térmica 500ml` — R$ 79,90; `Mochila Casual` — R$ 129,90; `Relógio Digital Smart` — R$ 149,90), evitando duplicação caso o script seja reexecutado. Abaixo está o modelo físico das tabelas:

```sql
CREATE DATABASE IF NOT EXISTS `mini_loja`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `mini_loja`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('cliente', 'admin') NOT NULL DEFAULT 'cliente',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `stock` INT UNSIGNED NOT NULL DEFAULT 0,
    `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/placeholder-product.svg',
    `status` ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_status` (`status`),
    KEY `idx_products_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `total` DECIMAL(10,2) NOT NULL,
    `status` ENUM('pendente', 'confirmado', 'enviado', 'entregue', 'cancelado') NOT NULL DEFAULT 'pendente',
    `shipping_address` VARCHAR(255) NOT NULL,
    `payment_method` VARCHAR(60) NOT NULL DEFAULT 'Pix (Simulado)',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_orders_user_id` (`user_id`),
    KEY `idx_orders_status` (`status`),
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order_id` (`order_id`),
    KEY `idx_order_items_product_id` (`product_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3.5 Especificação de APIs e Rotas

Por se tratar de uma aplicação PHP renderizada no servidor (*Server-Side Rendered*), as rotas correspondem aos scripts PHP acessados via HTTP `GET` e `POST`, com controle de sessão (`$_SESSION['user']` e `$_SESSION['cart']`) e validação CSRF em todas as operações de escrita (`POST`).

### Rotas da Loja (Área Pública e do Cliente)

| Rota PHP | Método | Parâmetros Principais | Controle de Acesso | Operação |
| :--- | :--- | :--- | :--- | :--- |
| `index.php` | `GET` | `busca` (opcional) | Público | Lista produtos ativos em cards Bootstrap 5 (com modal de visualização rápida) ou filtra por termo de pesquisa. |
| `product.php` | `GET` | `id` (obrigatório) | Público | Exibe detalhes do produto selecionado e itens relacionados. |
| `register.php` | `GET` / `POST` | `name`, `email`, `password`, `password_confirm`, `csrf_token` | Visitante (redireciona se logado) | Exibe formulário e cadastra novo cliente no MySQL. |
| `login.php` | `GET` / `POST` | `email`, `password`, `next` (opcional), `csrf_token` | Visitante (redireciona se logado) | Autentica usuário via `password_verify()` e regenera ID de sessão. |
| `logout.php` | `GET` / `POST` | `csrf_token` (obrigatório no `POST`) | Autenticado (redireciona para `index.php` se visitante) | Em `GET`, exibe apenas uma tela de confirmação com formulário `POST` protegido por `csrf_token` (não encerra a sessão via `GET`). Em `POST`, valida o token CSRF com `verificar_csrf()` e encerra a sessão PHP (`encerrar_sessao()`). |
| `cart.php` | `GET` | — | Público | Exibe itens do carrinho, quantidades, subtotal e total em `R$`. |
| `cart.php` | `POST` | `action` (`add`, `update`, `remove`, `clear`), `product_id`, `quantity`, `quantities[]`, `csrf_token` | Público (sessão) | Atualiza o carrinho em sessão validando estoque no MySQL. |
| `checkout.php` | `GET` / `POST` | `shipping_cep`, `shipping_address`, `payment_method`, `csrf_token` | Autenticado (`exigir_login`) | Valida CEP, endereço e estoque com `FOR UPDATE`, cria `orders` e `order_items` e debita estoque em transação PDO. |
| `orders.php` | `GET` | — | Autenticado (`exigir_login`) | Lista o histórico de pedidos e itens do cliente autenticado. |

### Rotas Administrativas (`/admin/`)

| Rota PHP | Método | Parâmetros Principais | Controle de Acesso | Operação |
| :--- | :--- | :--- | :--- | :--- |
| `admin/setup_admin.php` | `GET` / `POST` | `name`, `email`, `password`, `password_confirm`, `csrf_token` | Somente quando `COUNT(admin) == 0` (HTTP 403 depois) | Cria a primeira conta administradora de forma segura. |
| `admin/index.php` | `GET` | — | Administrador (`exigir_admin`) | Exibe dashboard com KPIs, últimos pedidos e alerta de estoque baixo. |
| `admin/products.php` | `GET` / `POST` | `action` (`update_stock`, `toggle_status`, `delete`), `product_id`, `stock`, `csrf_token` | Administrador (`exigir_admin`) | Lista produtos e executa ajuste rápido de estoque, ativação/desativação ou exclusão segura. |
| `admin/product_form.php` | `GET` / `POST` | GET: `id` (para edição). POST: `name`, `description`, `price`, `stock`, `status`, `existing_image`, `csrf_token` e arquivo `image_file` (`$_FILES`) | Administrador (`exigir_admin`) | Cadastra novo produto ou atualiza produto existente, com suporte a upload local (`multipart/form-data`) para `assets/images/`. |
| `admin/users.php` | `GET` / `POST` | GET: `busca` (opcional). POST: `action` (`create`, `update`, `delete`), `user_id`, `name`, `email`, `role`, `password`, `password_confirm`, `csrf_token` | Administrador (`exigir_admin`) | CRUD completo de usuários: lista/pesquisa, cadastra, edita (via modal Bootstrap 5) e exclui com proteções de integridade. |
| `admin/orders.php` | `GET` / `POST` | GET: `status` (filtro). POST: `order_id`, `status`, `csrf_token` | Administrador (`exigir_admin`) | Lista pedidos da loja e atualiza status; restaura estoque em transação caso o pedido seja cancelado. |

---

## 3.6 Estrutura de Diretórios

```text
mini_loja/
├── admin/
│   ├── index.php                  # Painel administrativo (KPIs, pedidos recentes, alertas de estoque)
│   ├── orders.php                 # Consulta de pedidos, filtros e atualização transacional de status
│   ├── product_form.php           # Formulário de cadastro e edição de produtos (com upload local)
│   ├── products.php               # Listagem de produtos, controle rápido de estoque, status e exclusão
│   ├── setup_admin.php            # Cadastro seguro e único da primeira conta administradora
│   └── users.php                  # CRUD completo de usuários (listar, pesquisar, criar, editar, excluir)
├── assets/
│   ├── css/
│   │   └── style.css              # Folha de estilos CSS3 (identidade branco, preto e verde)
│   ├── images/
│   │   ├── fone-bluetooth-pro.jpg       # Fotografia local do produto Fone Bluetooth Pro
│   │   ├── garrafa-termica-500ml.jpg    # Fotografia local do produto Garrafa Térmica 500ml
│   │   ├── mochila-casual.jpg           # Fotografia local do produto Mochila Casual
│   │   ├── placeholder-product.svg      # Imagem local padrão para novos produtos sem foto
│   │   └── relogio-digital-smart.jpg    # Fotografia local do produto Relógio Digital Smart
│   └── js/
│       └── main.js                # Validações, máscaras (CEP/BRL/inteiros), carrinho dinâmico e modais
├── config/
│   └── database.php               # Configuração centralizada da conexão PDO com o MySQL
├── db/
│   └── schema.sql                 # Script SQL completo (banco mini_loja, tabelas, FKs e 4 produtos)
├── includes/
│   ├── admin_footer.php           # Rodapé compartilhado e modal de confirmação do painel admin
│   ├── admin_header.php           # Cabeçalho e navegação compartilhada do painel administrativo
│   ├── auth.php                   # Controle de sessão, login, logout e middleware exigir_admin()
│   ├── footer.php                 # Rodapé semântico e modal de confirmação compartilhado da loja
│   ├── functions.php              # Formatação de moeda BRL, escape XSS, CSRF, flashes e carrinho
│   └── header.php                 # Cabeçalho semântico da loja (logo, busca, menu e carrinho)
├── tests/
│   └── run_tests.php              # Script automatizado de testes unitários e de integração (CLI PHP)
├── .gitignore                     # Regras de arquivos ignorados pelo Git
├── cart.php                       # Carrinho de compras (adicionar, atualizar, remover e limpar)
├── checkout.php                   # Finalização de pedido simulada com CEP e transação PDO
├── index.php                      # Página inicial com banner comercial, cards Bootstrap 5 e modal rápido
├── login.php                      # Autenticação de clientes e administradores
├── logout.php                     # Encerramento seguro de sessão
├── orders.php                     # Histórico de pedidos do cliente autenticado
├── product.php                    # Página individual de detalhes do produto
├── register.php                   # Cadastro de novos clientes
├── README.md                      # Guia completo de instalação, XAMPP, testes e GitHub
└── SAD.md                         # Documento de Arquitetura de Software (este arquivo)
```

> **Observação sobre a organização das pastas:** O projeto não utiliza uma pasta separada `views/`. As páginas PHP da raiz e de `admin/` renderizam diretamente seu próprio HTML5, enquanto a pasta `includes/` centraliza os componentes e templates reutilizáveis de interface (`header.php`, `footer.php`, `admin_header.php` e `admin_footer.php`), além dos módulos compartilhados de autenticação (`auth.php`) e funções auxiliares (`functions.php`).

---

## 3.7 Link do Repositório GitHub

> **Repositório oficial no GitHub:** `https://github.com/Giovana-oliveira1304/NovaStore`
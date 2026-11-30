-- ============================================================================
-- NovaStore (Mini-Loja Virtual)
-- Arquivo: db/schema.sql
-- Banco de Dados: MySQL / MariaDB (compatível com XAMPP)
-- Descrição: Criação do banco de dados, tabelas, relacionamentos e carga inicial
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `mini_loja`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `mini_loja`;

-- ----------------------------------------------------------------------------
-- 1. Tabela de usuários (clientes e administradores)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 2. Tabela de produtos do catálogo
-- Todos os preços utilizam DECIMAL(10,2) em Real Brasileiro (R$)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 3. Tabela de pedidos realizados
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 4. Tabela de itens de cada pedido
-- Registra o preço unitário no momento da compra para manter histórico fiel
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 5. Carga inicial dos 4 produtos obrigatórios da NovaStore
-- Evita duplicação caso o script seja reexecutado em um banco já populado
-- ----------------------------------------------------------------------------
INSERT INTO `products` (`name`, `description`, `price`, `stock`, `image`, `status`)
SELECT * FROM (
    SELECT
        'Fone Bluetooth Pro' AS `name`,
        'Fone de ouvido sem fio over-ear com conexão Bluetooth 5.3, cancelamento passivo de ruído, microfone integrado e bateria de longa duração para música, estudos e chamadas.' AS `description`,
        179.90 AS `price`,
        15 AS `stock`,
        'assets/images/fone-bluetooth-pro.jpg' AS `image`,
        'ativo' AS `status`
    UNION ALL
    SELECT
        'Garrafa Térmica 500ml',
        'Garrafa térmica em aço inoxidável com parede dupla a vácuo. Conserva bebidas geladas por até 24 horas ou quentes por até 12 horas, com tampa antivazamento e acabamento fosco.',
        79.90,
        25,
        'assets/images/garrafa-termica-500ml.jpg',
        'ativo'
    UNION ALL
    SELECT
        'Mochila Casual',
        'Mochila urbana resistente à água com compartimento acolchoado para notebook de até 15,6 polegadas, bolsos organizadores frontais e alças ergonômicas para o dia a dia.',
        129.90,
        12,
        'assets/images/mochila-casual.jpg',
        'ativo'
    UNION ALL
    SELECT
        'Relógio Digital Smart',
        'Relógio digital inteligente com tela de alta nitidez, monitoramento de passos e atividades físicas, notificações do celular, cronômetro e pulseira esportiva confortável.',
        149.90,
        10,
        'assets/images/relogio-digital-smart.jpg',
        'ativo'
) AS novos_produtos
WHERE NOT EXISTS (SELECT 1 FROM `products` LIMIT 1);

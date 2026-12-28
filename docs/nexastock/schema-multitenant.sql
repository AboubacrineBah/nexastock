-- docs/nexastock/schema-multitenant.sql
-- Schéma cible NexaStock (MySQL 8 / MariaDB 10.11+). Proposition à valider avant migrations Laravel.
-- Montants : entiers XOF. Stock : unité pivot = demi-pièce (1 pièce = 2).
-- Chaque FK métier est composite (tenant_id, x_id) : la base refuse tout lien inter-boutiques.
SET NAMES utf8mb4;

CREATE TABLE tenants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  phone VARCHAR(30), address VARCHAR(255), city VARCHAR(80),
  currency CHAR(3) NOT NULL DEFAULT 'XOF',
  status ENUM('trial','active','suspended') NOT NULL DEFAULT 'trial',
  trial_ends_at DATETIME, subscription_ends_at DATETIME,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
);

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  email_verified_at TIMESTAMP NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('owner','stock_manager','seller') NOT NULL DEFAULT 'seller',
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  remember_token VARCHAR(100),
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE brands (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id), UNIQUE (tenant_id, name),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  brand_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(60) NOT NULL,
  loose_half_pieces INT UNSIGNED NOT NULL DEFAULT 0,   -- hors balles fermées
  stock_value_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,  -- valeur totale au CMP
  min_half_pieces INT UNSIGNED NOT NULL DEFAULT 0,
  price_piece_xof BIGINT UNSIGNED NOT NULL,
  price_half_piece_xof BIGINT UNSIGNED NOT NULL,
  price_bale_xof BIGINT UNSIGNED,
  archived_at DATETIME,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id), UNIQUE (tenant_id, sku),
  FOREIGN KEY (tenant_id, brand_id) REFERENCES brands(tenant_id, id)
);

CREATE TABLE bale_stocks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  pieces_per_bale SMALLINT UNSIGNED NOT NULL,
  sealed_bales INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, product_id, pieces_per_bale),
  FOREIGN KEY (tenant_id, product_id) REFERENCES products(tenant_id, id),
  CHECK (pieces_per_bale > 0)
);

CREATE TABLE suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL, phone VARCHAR(30), address VARCHAR(255),
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL, phone VARCHAR(30), address VARCHAR(255),
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE receptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  number VARCHAR(30) NOT NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  received_at DATETIME NOT NULL,
  transport_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,
  truck_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,
  handling_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,
  allocation_method ENUM('by_bale','by_value') NOT NULL DEFAULT 'by_bale',
  goods_total_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,  -- dette fournisseur, hors frais
  created_by BIGINT UNSIGNED NOT NULL,
  validated_by BIGINT UNSIGNED, validated_at DATETIME,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id), UNIQUE (tenant_id, number),
  FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers(tenant_id, id),
  FOREIGN KEY (tenant_id, created_by) REFERENCES users(tenant_id, id),
  FOREIGN KEY (tenant_id, validated_by) REFERENCES users(tenant_id, id)
);

CREATE TABLE reception_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  reception_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  bales INT UNSIGNED NOT NULL,
  pieces_per_bale SMALLINT UNSIGNED NOT NULL,
  bale_price_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,
  allocated_fees_xof BIGINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (tenant_id, reception_id) REFERENCES receptions(tenant_id, id),
  FOREIGN KEY (tenant_id, product_id) REFERENCES products(tenant_id, id),
  CHECK (bales > 0 AND pieces_per_bale > 0)
);

CREATE TABLE sales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED,                          -- obligatoire si crédit (service)
  number VARCHAR(30) NOT NULL,
  client_uuid CHAR(36) NOT NULL,                        -- idempotence (double clic, resynchro)
  status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  total_xof BIGINT UNSIGNED NOT NULL,
  sold_at DATETIME NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  cancelled_by BIGINT UNSIGNED, cancelled_at DATETIME,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, id), UNIQUE (tenant_id, number), UNIQUE (tenant_id, client_uuid),
  KEY (tenant_id, sold_at), KEY (tenant_id, customer_id),
  FOREIGN KEY (tenant_id, customer_id) REFERENCES customers(tenant_id, id),
  FOREIGN KEY (tenant_id, created_by) REFERENCES users(tenant_id, id),
  FOREIGN KEY (tenant_id, cancelled_by) REFERENCES users(tenant_id, id)
);

CREATE TABLE sale_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  sale_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  packaging ENUM('bale','piece','half_piece') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  pieces_per_bale SMALLINT UNSIGNED,                    -- figé si vente en balle
  half_pieces INT UNSIGNED NOT NULL,
  unit_price_xof BIGINT UNSIGNED NOT NULL,
  line_total_xof BIGINT UNSIGNED NOT NULL,
  cogs_xof BIGINT UNSIGNED NOT NULL,                    -- coût figé, masqué aux vendeurs
  FOREIGN KEY (tenant_id, sale_id) REFERENCES sales(tenant_id, id),
  FOREIGN KEY (tenant_id, product_id) REFERENCES products(tenant_id, id),
  CHECK (quantity > 0 AND half_pieces > 0),
  CHECK (packaging <> 'bale' OR pieces_per_bale IS NOT NULL)
);

CREATE TABLE customer_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  sale_id BIGINT UNSIGNED NOT NULL,
  client_uuid CHAR(36) NOT NULL,
  amount_xof BIGINT UNSIGNED NOT NULL,
  method ENUM('cash','wave','orange_money','mtn_momo') NOT NULL,
  reference VARCHAR(100),
  paid_at DATETIME NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  voided_by BIGINT UNSIGNED, voided_at DATETIME,        -- jamais de DELETE
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, client_uuid),
  FOREIGN KEY (tenant_id, sale_id) REFERENCES sales(tenant_id, id),
  FOREIGN KEY (tenant_id, created_by) REFERENCES users(tenant_id, id),
  FOREIGN KEY (tenant_id, voided_by) REFERENCES users(tenant_id, id),
  CHECK (amount_xof > 0)
);

CREATE TABLE supplier_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  reception_id BIGINT UNSIGNED NOT NULL,
  client_uuid CHAR(36) NOT NULL,
  amount_xof BIGINT UNSIGNED NOT NULL,
  method ENUM('cash','wave','orange_money','mtn_momo') NOT NULL,
  reference VARCHAR(100),
  paid_at DATETIME NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  voided_by BIGINT UNSIGNED, voided_at DATETIME,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE (tenant_id, client_uuid),
  FOREIGN KEY (tenant_id, reception_id) REFERENCES receptions(tenant_id, id),
  FOREIGN KEY (tenant_id, created_by) REFERENCES users(tenant_id, id),
  FOREIGN KEY (tenant_id, voided_by) REFERENCES users(tenant_id, id),
  CHECK (amount_xof > 0)
);

-- Grand livre : insertion seule. Une correction = un nouveau mouvement.
CREATE TABLE stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  type ENUM('opening','reception','sale','bale_opening','adjustment','sale_cancel','reception_cancel') NOT NULL,
  pieces_per_bale SMALLINT NOT NULL DEFAULT 0,
  delta_sealed_bales INT NOT NULL DEFAULT 0,
  delta_loose_half_pieces INT NOT NULL DEFAULT 0,
  delta_half_pieces INT NOT NULL,
  delta_value_xof BIGINT NOT NULL DEFAULT 0,
  sale_id BIGINT UNSIGNED, reception_id BIGINT UNSIGNED,
  reason VARCHAR(255),
  user_id BIGINT UNSIGNED NOT NULL,
  occurred_at DATETIME NOT NULL,
  created_at TIMESTAMP NULL,
  KEY (tenant_id, product_id, occurred_at),
  FOREIGN KEY (tenant_id, product_id) REFERENCES products(tenant_id, id),
  FOREIGN KEY (tenant_id, sale_id) REFERENCES sales(tenant_id, id),
  FOREIGN KEY (tenant_id, reception_id) REFERENCES receptions(tenant_id, id),
  FOREIGN KEY (tenant_id, user_id) REFERENCES users(tenant_id, id),
  CHECK (delta_sealed_bales = 0 OR pieces_per_bale > 0),
  CHECK (delta_half_pieces = delta_loose_half_pieces + delta_sealed_bales * pieces_per_bale * 2)
);

CREATE TABLE document_sequences (
  tenant_id BIGINT UNSIGNED NOT NULL,
  type ENUM('sale','reception') NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (tenant_id, type, year),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

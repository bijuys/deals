<?php
/** Database schema (portable SQLite / MySQL). */
function schema_sql(string $driver): array
{
    $pk   = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $text = $driver === 'mysql' ? 'MEDIUMTEXT' : 'TEXT';
    $tail = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $t = [];
    $t[] = "CREATE TABLE IF NOT EXISTS settings (skey VARCHAR(100) PRIMARY KEY, svalue $text)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS users (id $pk, name VARCHAR(120), email VARCHAR(190) UNIQUE, password_hash VARCHAR(255), role VARCHAR(20) DEFAULT 'admin', last_login DATETIME NULL, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS stores (id $pk, name VARCHAR(120), slug VARCHAR(140) UNIQUE, logo VARCHAR(500), website VARCHAR(500), domains VARCHAR(500), color VARCHAR(20) DEFAULT '#334155', affiliate_param VARCHAR(500), affiliate_template VARCHAR(1000), description $text, is_active INT DEFAULT 1, is_featured INT DEFAULT 1, sort_order INT DEFAULT 0, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS categories (id $pk, name VARCHAR(120), slug VARCHAR(140) UNIQUE, icon VARCHAR(20), color VARCHAR(20), parent_id INT NULL, description $text, sort_order INT DEFAULT 0, is_active INT DEFAULT 1, show_on_home INT DEFAULT 1, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS deals (id $pk, title VARCHAR(300), slug VARCHAR(320) UNIQUE, store_id INT NULL, category_id INT NULL, product_url VARCHAR(1500), affiliate_url VARCHAR(1500), image VARCHAR(1000), gallery $text, price DECIMAL(12,2) NULL, mrp DECIMAL(12,2) NULL, discount INT DEFAULT 0, coupon_code VARCHAR(80), short_desc VARCHAR(500), description $text, features $text, rating DECIMAL(3,1) NULL, status VARCHAR(20) DEFAULT 'published', is_featured INT DEFAULT 0, is_hot INT DEFAULT 0, starts_at DATETIME NULL, expires_at DATETIME NULL, views INT DEFAULT 0, clicks INT DEFAULT 0, source VARCHAR(30) DEFAULT 'manual', external_id VARCHAR(190), is_demo INT DEFAULT 0, created_at DATETIME NULL, updated_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS coupons (id $pk, store_id INT NULL, title VARCHAR(300), code VARCHAR(80), discount_text VARCHAR(80), description $text, url VARCHAR(1500), expires_at DATETIME NULL, is_exclusive INT DEFAULT 0, is_verified INT DEFAULT 1, is_active INT DEFAULT 1, clicks INT DEFAULT 0, is_demo INT DEFAULT 0, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS slides (id $pk, title VARCHAR(200), subtitle VARCHAR(300), image VARCHAR(1000), link VARCHAR(1000), button_text VARCHAR(60), new_tab INT DEFAULT 0, sort_order INT DEFAULT 0, is_active INT DEFAULT 1, starts_at DATETIME NULL, ends_at DATETIME NULL, is_demo INT DEFAULT 0, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS posts (id $pk, type VARCHAR(20) DEFAULT 'blog', title VARCHAR(300), slug VARCHAR(320), excerpt VARCHAR(600), content $text, image VARCHAR(1000), event_date DATETIME NULL, event_location VARCHAR(200), status VARCHAR(20) DEFAULT 'published', meta_title VARCHAR(200), meta_desc VARCHAR(400), views INT DEFAULT 0, is_demo INT DEFAULT 0, published_at DATETIME NULL, created_at DATETIME NULL, updated_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS menu_items (id $pk, location VARCHAR(30), label VARCHAR(120), url VARCHAR(500), new_tab INT DEFAULT 0, sort_order INT DEFAULT 0, is_active INT DEFAULT 1)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS feeds (id $pk, name VARCHAR(150), url VARCHAR(1500), format VARCHAR(10) DEFAULT 'csv', store_id INT NULL, category_id INT NULL, mapping $text, auto_publish INT DEFAULT 0, default_days INT DEFAULT 7, is_active INT DEFAULT 1, last_run_at DATETIME NULL, last_result VARCHAR(500), created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS clicks (id $pk, deal_id INT NULL, coupon_id INT NULL, store_id INT NULL, referrer VARCHAR(500), created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS subscribers (id $pk, email VARCHAR(190) UNIQUE, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS messages (id $pk, name VARCHAR(150), email VARCHAR(190), subject VARCHAR(250), message $text, is_read INT DEFAULT 0, created_at DATETIME NULL)$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS login_attempts (id $pk, ip VARCHAR(64), created_at DATETIME NULL)$tail";
    $t[] = "CREATE INDEX idx_deals_status ON deals (status, expires_at)";
    $t[] = "CREATE INDEX idx_deals_cat ON deals (category_id)";
    $t[] = "CREATE INDEX idx_deals_store ON deals (store_id)";
    $t[] = "CREATE INDEX idx_deals_ext ON deals (external_id)";
    $t[] = "CREATE INDEX idx_posts_type ON posts (type, status)";
    $t[] = "CREATE INDEX idx_clicks_date ON clicks (created_at)";
    return $t;
}

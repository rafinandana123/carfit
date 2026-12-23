-- =====================================================================
--  CarFit - Skema database (MariaDB 10.4+ / MySQL 5.7+)
--  Impor lewat phpMyAdmin atau jalankan setup.php (otomatis).
--  Aman dijalankan ulang: memakai IF NOT EXISTS.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS carfit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE carfit;

CREATE TABLE IF NOT EXISTS users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(80)  NOT NULL,
  email          VARCHAR(150) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('user','admin')     NOT NULL DEFAULT 'user',
  status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS brands (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(60) NOT NULL,
  is_base     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brands_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cars (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug          VARCHAR(120) NOT NULL,
  brand_id      INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  year          SMALLINT UNSIGNED NOT NULL,
  body_type     ENUM('MPV','Hatchback','SUV','Sedan','Pickup','Lainnya') NOT NULL DEFAULT 'Lainnya',
  cond_type     ENUM('Baru','Bekas') NOT NULL DEFAULT 'Bekas',
  energy        ENUM('Bensin','Diesel','Listrik') NOT NULL DEFAULT 'Bensin',
  price         BIGINT UNSIGNED NOT NULL,
  kmpl          DECIMAL(6,2) NOT NULL,
  energy_price  INT UNSIGNED NOT NULL DEFAULT 0,
  tax           BIGINT UNSIGNED NOT NULL DEFAULT 0,
  service       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  reserve       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  initial_cost  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  image         VARCHAR(80) NULL,
  status        ENUM('published','draft') NOT NULL DEFAULT 'published',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cars_slug (slug),
  KEY idx_cars_brand (brand_id),
  KEY idx_cars_status_price (status, price),
  CONSTRAINT fk_cars_brand FOREIGN KEY (brand_id) REFERENCES brands (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_cars_price CHECK (price > 0),
  CONSTRAINT chk_cars_kmpl CHECK (kmpl > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_profiles (
  user_id       INT UNSIGNED NOT NULL,
  income        BIGINT UNSIGNED NOT NULL,
  expenses      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  installments  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  savings       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  dependents    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  distance      INT UNSIGNED NOT NULL DEFAULT 0,
  purpose       ENUM('kerja','keluarga','hobi') NOT NULL DEFAULT 'kerja',
  method        ENUM('cash','credit') NOT NULL DEFAULT 'credit',
  dp            BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tenor         SMALLINT UNSIGNED NOT NULL DEFAULT 48,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analysis_histories (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED NOT NULL,
  car_id            INT UNSIGNED NULL,
  signature         CHAR(64) NOT NULL,
  status            ENUM('SESUAI','PERLU PERTIMBANGAN','BELUM SESUAI') NOT NULL,
  monthly_load      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ratio             DECIMAL(8,2) NOT NULL DEFAULT 0,
  car_snapshot      LONGTEXT NOT NULL,
  profile_snapshot  LONGTEXT NOT NULL,
  options_snapshot  LONGTEXT NOT NULL,
  result_snapshot   LONGTEXT NOT NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_hist_user_created (user_id, created_at),
  KEY idx_hist_user_sig (user_id, signature),
  KEY idx_hist_created (created_at),
  KEY idx_hist_status (status),
  CONSTRAINT fk_hist_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_car FOREIGN KEY (car_id) REFERENCES cars (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  action      VARCHAR(40) NOT NULL,
  entity      VARCHAR(30) NOT NULL DEFAULT '',
  entity_id   INT UNSIGNED NULL,
  detail      VARCHAR(255) NOT NULL DEFAULT '',
  ip          VARCHAR(45) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(150) NOT NULL,
  ip            VARCHAR(45) NOT NULL,
  attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attempts_email (email, attempted_at),
  KEY idx_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

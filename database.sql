CREATE DATABASE IF NOT EXISTS servisinaja
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE servisinaja;

CREATE TABLE IF NOT EXISTS consultations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_name VARCHAR(100) NOT NULL,
  customer_phone VARCHAR(30) NULL,
  laptop_model VARCHAR(150) NOT NULL,
  service_type VARCHAR(80) NOT NULL,
  service_category VARCHAR(80) NULL,
  service_area VARCHAR(150) NOT NULL,
  service_address TEXT NULL,
  payment_method VARCHAR(20) NOT NULL DEFAULT 'cash',
  service_price INT UNSIGNED NULL DEFAULT NULL,
  chat_token CHAR(64) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE INDEX uq_consultations_chat_token (chat_token),
  INDEX idx_consultations_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  consultation_id BIGINT UNSIGNED NOT NULL,
  sender VARCHAR(20) NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  INDEX idx_chat_messages_consultation_created (consultation_id, created_at),
  CONSTRAINT fk_chat_messages_consultation
    FOREIGN KEY (consultation_id) REFERENCES consultations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
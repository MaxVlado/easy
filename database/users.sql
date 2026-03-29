-- База из config/database.php (при необходимости замените имя)
CREATE DATABASE IF NOT EXISTS `easy`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `easy`;

-- Простая таблица пользователей (логин по email + password_hash)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Тестовый пользователь (по умолчанию admin@example.com / secret) — из корня проекта одной командой:
--   php database/seed-user.php
-- Свой email и пароль: php database/seed-user.php you@mail.com ваш_пароль

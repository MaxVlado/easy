<?php

declare(strict_types=1);

/**
 * Создаёт тестового пользователя (по умолчанию admin@example.com / secret).
 * Запуск из корня проекта: php database/seed-user.php
 */

$root = dirname(__DIR__);
$config = require $root . '/config/database.php';

$email = $argv[1] ?? 'admin@example.com';
$plain = $argv[2] ?? 'secret';

$pdo = new PDO(
    $config['dsn'],
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

$hash = password_hash($plain, PASSWORD_DEFAULT);

$sql = 'INSERT INTO users (email, password) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE password = VALUES(password)';
$stmt = $pdo->prepare($sql);
$stmt->execute([$email, $hash]);

echo "OK: {$email}\n";

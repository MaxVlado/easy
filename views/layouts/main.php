<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php App\Core\View::yield('title', 'Easy'); ?></title>
    <?php App\Core\View::yield('meta'); ?>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
    <nav>
        <a href="/">Главная</a>
        <a href="/blog">Блог</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="<?= e(admin_path('posts')) ?>">Админка</a>
            <a href="/logout">Выйти</a>
        <?php else: ?>
            <a href="/login">Вход</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
    <?php if ($msg = App\Core\Flash::get('success')): ?>
        <p class="flash flash-success"><?= e($msg) ?></p>
    <?php endif; ?>
    <?php if ($msg = App\Core\Flash::get('error')): ?>
        <p class="flash flash-error"><?= e($msg) ?></p>
    <?php endif; ?>

    <?php App\Core\View::yield('content'); ?>
</main>
</body>
</html>

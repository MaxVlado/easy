<?php App\Core\View::start('title'); ?>Главная<?php App\Core\View::end(); ?>

<section>
    <h1>Easy</h1>
    <p>Минимальное приложение на PHP без фреймворка (см. <code>docs/plan.md</code>).</p>
    <p><a href="/blog">Блог</a><?php if (!empty($_SESSION['user_id'])): ?> · <a href="<?= e(admin_path('posts')) ?>">Админка</a><?php endif; ?></p>
</section>

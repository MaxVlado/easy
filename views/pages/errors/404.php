<?php App\Core\View::start('title'); ?>404<?php App\Core\View::end(); ?>

<section>
    <h1>404</h1>
    <p><?= e($message ?? 'Страница не найдена') ?></p>
    <p><a href="/">На главную</a> · <a href="/blog">Блог</a></p>
</section>

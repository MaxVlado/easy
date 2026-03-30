<?php App\Core\View::start('title'); ?>Ошибка<?php App\Core\View::end(); ?>

<section>
    <h1>Ошибка</h1>
    <p><?= e($message ?? '') ?></p>
    <p><a href="<?= e(admin_path('posts')) ?>">К списку записей</a></p>
</section>

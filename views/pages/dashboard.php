<?php App\Core\View::start('title'); ?>Кабинет<?php App\Core\View::end(); ?>

<section>
    <h1>Личный кабинет</h1>
    <p>ID пользователя в сессии: <strong><?= e((string) ($userId ?? '')) ?></strong></p>
</section>

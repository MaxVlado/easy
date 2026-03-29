<?php App\Core\View::start('title'); ?>Вход<?php App\Core\View::end(); ?>

<section class="auth">
    <h1>Вход</h1>

    <form method="post" action="/login" class="stack">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

        <label>
            Email
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="username">
        </label>

        <label>
            Пароль
            <input type="password" name="password" required autocomplete="current-password">
        </label>

        <button type="submit">Войти</button>
    </form>
</section>

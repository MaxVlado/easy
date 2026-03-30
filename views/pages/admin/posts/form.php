<?php
$isEdit = $post !== null && isset($post['id']);
$title = $post['title'] ?? '';
$slug = $post['slug'] ?? '';
$content = $post['content'] ?? '';
$isVisible = $post !== null && !empty($post['is_visible']);
$metaTitle = $post['meta_title'] ?? '';
$metaDescription = $post['meta_description'] ?? '';
$errors = $errors ?? [];
?>
<?php App\Core\View::start('title'); ?><?= $isEdit ? 'Редактировать' : 'Новая запись' ?><?php App\Core\View::end(); ?>

<section class="admin-form-page">
    <h1><?= $isEdit ? 'Редактировать запись' : 'Новая запись' ?></h1>

    <form method="post" action="<?= e($formAction) ?>" class="admin-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

        <label>
            Заголовок *
            <input type="text" name="title" value="<?= e((string) $title) ?>" required maxlength="500">
        </label>
        <?php if (!empty($errors['title'])): ?>
            <ul class="field-errors"><?php foreach ($errors['title'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>

        <label>
            Slug (оставьте пустым — сгенерируется из заголовка)
            <input type="text" name="slug" value="<?= e((string) $slug) ?>" maxlength="255" placeholder="латиница-цифры-дефис">
        </label>

        <label>
            Текст *
            <textarea name="content" class="tinymce" rows="16" cols="80"><?= e((string) $content) ?></textarea>
        </label>
        <?php if (!empty($errors['content'])): ?>
            <ul class="field-errors"><?php foreach ($errors['content'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>

        <label class="checkbox-row">
            <input type="checkbox" name="is_visible" value="1" <?= $isVisible ? 'checked' : '' ?>>
            Виден на сайте
        </label>

        <fieldset class="seo-fieldset">
            <legend>SEO</legend>
            <label>
                Meta title
                <input type="text" name="meta_title" value="<?= e((string) $metaTitle) ?>" maxlength="255" placeholder="Пусто = заголовок записи">
            </label>
            <label>
                Meta description
                <textarea name="meta_description" rows="3" maxlength="500" placeholder="Краткое описание для поисковиков"><?= e((string) $metaDescription) ?></textarea>
            </label>
        </fieldset>

        <div class="form-actions">
            <button type="submit"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button>
            <a href="<?= e(admin_path('posts')) ?>">Отмена</a>
        </div>
    </form>
</section>

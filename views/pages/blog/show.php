<?php App\Core\View::start('meta'); ?>
<?php if ($metaDescription !== ''): ?>
<meta name="description" content="<?= e($metaDescription) ?>">
<?php endif; ?>
<?php App\Core\View::end(); ?>

<?php App\Core\View::start('title'); ?><?= e($pageTitle) ?><?php App\Core\View::end(); ?>

<article class="post-single">
    <header>
        <h1><?= e((string) $post['title']) ?></h1>
        <time datetime="<?= e((string) $post['created_at']) ?>"><?= e((string) $post['created_at']) ?></time>
    </header>
    <div class="post-single__body">
        <?= $post['content'] ?>
    </div>
</article>

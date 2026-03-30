<?php App\Core\View::start('title'); ?>Блог<?php App\Core\View::end(); ?>

<section class="blog-list">
    <h1>Блог</h1>

    <?php if ($posts->data === []): ?>
        <p>Пока нет записей.</p>
    <?php else: ?>
        <ul class="blog-list__items">
            <?php foreach ($posts->data as $row): ?>
                <li>
                    <a href="/blog/<?= e((string) $row['slug']) ?>"><?= e((string) $row['title']) ?></a>
                    <time datetime="<?= e((string) $row['created_at']) ?>"><?= e((string) $row['created_at']) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($posts->hasPages()): ?>
            <nav class="pagination">
                <?php if ($posts->hasPrev()): ?>
                    <a href="?page=<?= (int) $posts->prevPage() ?>">← Назад</a>
                <?php endif; ?>
                <?php foreach ($posts->pages(3) as $p): ?>
                    <a href="?page=<?= (int) $p ?>" class="<?= $p === $posts->currentPage ? 'is-active' : '' ?>"><?= (int) $p ?></a>
                <?php endforeach; ?>
                <?php if ($posts->hasNext()): ?>
                    <a href="?page=<?= (int) $posts->nextPage() ?>">Вперёд →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php App\Core\View::start('title'); ?>Все записи<?php App\Core\View::end(); ?>

<section>
    <h1>Записи</h1>
    <p><a class="admin-button" href="<?= e(admin_path('posts/create')) ?>">Добавить запись</a></p>

    <?php if ($list->data === []): ?>
        <p>Записей пока нет.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Заголовок</th>
                    <th>Slug</th>
                    <th>Виден</th>
                    <th>Создан</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list->data as $row): ?>
                    <tr>
                        <td><?= e((string) $row['title']) ?></td>
                        <td><code><?= e((string) $row['slug']) ?></code></td>
                        <td><?= !empty($row['is_visible']) ? 'да' : 'нет' ?></td>
                        <td><?= e((string) $row['created_at']) ?></td>
                        <td class="admin-table__actions">
                            <a href="<?= e(admin_path('posts/' . (int) $row['id'] . '/edit')) ?>">Изменить</a>
                            <form method="post" action="<?= e(admin_path('posts/' . (int) $row['id'] . '/delete')) ?>" class="inline-form" onsubmit="return confirm('Удалить запись?');">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <button type="submit" class="link-button">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($list->hasPages()): ?>
            <nav class="pagination">
                <?php if ($list->hasPrev()): ?>
                    <a href="?page=<?= (int) $list->prevPage() ?>">←</a>
                <?php endif; ?>
                <?php foreach ($list->pages(3) as $p): ?>
                    <a href="?page=<?= (int) $p ?>" class="<?= $p === $list->currentPage ? 'is-active' : '' ?>"><?= (int) $p ?></a>
                <?php endforeach; ?>
                <?php if ($list->hasNext()): ?>
                    <a href="?page=<?= (int) $list->nextPage() ?>">→</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

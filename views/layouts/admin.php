<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?php $appCfg = require dirname(__DIR__, 2) . '/config/app.php'; ?>
    <title><?php App\Core\View::yield('title', 'Админка'); ?> — <?= e($appCfg['name'] ?? 'Easy') ?></title>
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="admin-root">
<div class="admin-bar">
    <span class="admin-bar__brand"><?= e($appName ?? 'Easy') ?></span>
    <a class="admin-bar__link" href="/" target="_blank" rel="noopener">Перейти на сайт</a>
    <span class="admin-bar__user"><?= isset($_SESSION['user_id']) ? 'ID: ' . (int) $_SESSION['user_id'] : '' ?></span>
    <a class="admin-bar__link" href="/logout">Выйти</a>
</div>
<div class="admin-wrap">
    <aside class="admin-sidebar">
        <nav class="admin-nav">
            <a href="<?= e(admin_path('posts')) ?>" class="admin-nav__link">Записи</a>
            <a href="<?= e(admin_path('posts/create')) ?>" class="admin-nav__link">Добавить запись</a>
            <a href="/blog" class="admin-nav__link" target="_blank" rel="noopener">Блог</a>
        </nav>
    </aside>
    <div class="admin-main">
        <main class="admin-content">
            <?php if ($msg = App\Core\Flash::get('success')): ?>
                <p class="flash flash-success"><?= e($msg) ?></p>
            <?php endif; ?>
            <?php if ($msg = App\Core\Flash::get('error')): ?>
                <p class="flash flash-error"><?= e($msg) ?></p>
            <?php endif; ?>
            <?php App\Core\View::yield('content'); ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.querySelector('textarea.tinymce');
    if (!el || typeof tinymce === 'undefined') return;
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var token = csrf ? csrf.getAttribute('content') : '';
    tinymce.init({
        selector: 'textarea.tinymce',
        height: 420,
        menubar: false,
        plugins: 'link lists image code autoresize',
        toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist | link image | code',
        relative_urls: false,
        convert_urls: true,
        images_upload_handler: function (blobInfo, progress) {
            return new Promise(function (resolve, reject) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '<?= e(admin_path('upload')) ?>');
                xhr.onload = function () {
                    if (xhr.status === 419) { reject('CSRF'); return; }
                    if (xhr.status < 200 || xhr.status >= 300) { reject('HTTP ' + xhr.status); return; }
                    var json = JSON.parse(xhr.responseText);
                    if (json.location) { resolve(json.location); }
                    else { reject(json.error || 'Ошибка загрузки'); }
                };
                xhr.onerror = function () { reject('Network'); };
                var formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());
                formData.append('_csrf', token);
                xhr.send(formData);
            });
        }
    });
});
</script>
</body>
</html>

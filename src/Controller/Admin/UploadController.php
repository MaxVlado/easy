<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\BaseController;
use App\Core\Response;

class UploadController extends BaseController
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIME = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    public function image(): void
    {
        if (!csrf_valid()) {
            $this->jsonError('CSRF', 419);
        }

        $file = $_FILES['file'] ?? $_FILES['upload'] ?? null;

        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->jsonError('Файл не получен', 400);
        }

        $tmp = $file['tmp_name'];
        $mime = mime_content_type($tmp) ?: '';

        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            $this->jsonError('Допустимы только изображения JPEG, PNG, GIF, WebP', 400);
        }

        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            $this->jsonError('Файл больше 2 МБ', 400);
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'bin',
        };

        $sub = date('Y/m');
        $dir = dirname(__DIR__, 3) . '/public/uploads/' . $sub;

        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            $this->jsonError('Не удалось создать каталог', 500);
        }

        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        $path = $dir . '/' . $name;

        if (!move_uploaded_file($tmp, $path)) {
            $this->jsonError('Не удалось сохранить файл', 500);
        }

        $url = '/uploads/' . $sub . '/' . $name;
        (Response::json(['location' => $url]))->send();
        exit;
    }

    private function jsonError(string $message, int $status): void
    {
        (Response::json(['error' => $message], $status))->send();
        exit;
    }
}

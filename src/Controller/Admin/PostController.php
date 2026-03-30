<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\BaseController;
use App\Core\Flash;
use App\Service\PostService;

class PostController extends BaseController
{
    public function __construct(
        protected PostService $posts,
    ) {
    }

    public function index(): void
    {
        $list = $this->posts->paginateAdmin(15);

        $this->adminView('pages/admin/posts/index', [
            'list' => $list,
        ]);
    }

    public function create(): void
    {
        $this->adminView('pages/admin/posts/form', [
            'post' => null,
            'formAction' => admin_path('posts'),
            'formMethod' => 'post',
        ]);
    }

    public function store(): void
    {
        verify_csrf();

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId < 1) {
            $this->redirect('/login');
        }

        $result = $this->posts->create($_POST, $userId);

        if ($result['errors'] !== []) {
            Flash::set('error', 'Исправьте ошибки в форме.');
            $this->adminView('pages/admin/posts/form', [
                'post' => [
                    'title' => $_POST['title'] ?? '',
                    'slug' => $_POST['slug'] ?? '',
                    'content' => $_POST['content'] ?? '',
                    'is_visible' => !empty($_POST['is_visible']),
                    'meta_title' => $_POST['meta_title'] ?? '',
                    'meta_description' => $_POST['meta_description'] ?? '',
                    'id' => null,
                ],
                'formAction' => admin_path('posts'),
                'formMethod' => 'post',
                'errors' => $result['errors'],
            ]);

            return;
        }

        Flash::set('success', 'Запись создана.');
        $this->redirect(admin_path('posts'));
    }

    public function edit(int $id): void
    {
        $post = $this->posts->findById($id);

        if ($post === null) {
            http_response_code(404);
            $this->adminView('pages/admin/error', ['message' => 'Запись не найдена']);

            return;
        }

        $this->adminView('pages/admin/posts/form', [
            'post' => $post,
            'formAction' => admin_path('posts/' . $id . '/edit'),
            'formMethod' => 'post',
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        verify_csrf();

        $result = $this->posts->update($id, $_POST);

        if (array_key_exists('id', $result['errors'])) {
            http_response_code(404);
            $this->adminView('pages/admin/error', ['message' => 'Запись не найдена']);

            return;
        }

        if ($result['errors'] !== []) {
            Flash::set('error', 'Исправьте ошибки в форме.');
            $post = $this->posts->findById($id);

            if ($post === null) {
                http_response_code(404);
                $this->adminView('pages/admin/error', ['message' => 'Запись не найдена']);

                return;
            }

            $this->adminView('pages/admin/posts/form', [
                'post' => array_merge($post, [
                    'title' => $_POST['title'] ?? $post['title'],
                    'slug' => $_POST['slug'] ?? $post['slug'],
                    'content' => $_POST['content'] ?? $post['content'],
                    'is_visible' => !empty($_POST['is_visible']),
                    'meta_title' => $_POST['meta_title'] ?? '',
                    'meta_description' => $_POST['meta_description'] ?? '',
                ]),
                'formAction' => admin_path('posts/' . $id . '/edit'),
                'formMethod' => 'post',
                'errors' => $result['errors'],
            ]);

            return;
        }

        Flash::set('success', 'Запись сохранена.');
        $this->redirect(admin_path('posts'));
    }

    public function destroy(int $id): void
    {
        verify_csrf();

        if (!$this->posts->delete($id)) {
            Flash::set('error', 'Не удалось удалить запись.');
        } else {
            Flash::set('success', 'Запись удалена.');
        }

        $this->redirect(admin_path('posts'));
    }
}

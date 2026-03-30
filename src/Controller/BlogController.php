<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\BaseController;
use App\Service\PostService;

class BlogController extends BaseController
{
    public function __construct(
        protected PostService $posts,
    ) {
    }

    public function index(): void
    {
        $list = $this->posts->paginatePublic(10);

        $this->view('pages/blog/index', [
            'posts' => $list,
        ]);
    }

    public function show(string $slug): void
    {
        $post = $this->posts->findPublicBySlug($slug);

        if ($post === null) {
            http_response_code(404);
            $this->view('pages/errors/404', ['message' => 'Запись не найдена']);

            return;
        }

        $pageTitle = $post['meta_title'] !== null && $post['meta_title'] !== ''
            ? (string) $post['meta_title']
            : (string) $post['title'];
        $metaDescription = $post['meta_description'] !== null ? (string) $post['meta_description'] : '';

        $this->view('pages/blog/show', [
            'post' => $post,
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
        ]);
    }
}

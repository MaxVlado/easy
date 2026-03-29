<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\BaseController;

class HomeController extends BaseController
{
    public function index(): void
    {
        $this->view('pages/home', []);
    }

    public function dashboard(): void
    {
        $this->view('pages/dashboard', [
            'userId' => $_SESSION['user_id'] ?? null,
        ]);
    }
}

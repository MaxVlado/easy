<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\BaseController;

class DashboardController extends BaseController
{
    public function home(): void
    {
        $this->redirect(admin_path('posts'));
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\BaseController;
use App\Core\Flash;
use App\Core\Validator;
use App\Service\AuthService;

class AuthController extends BaseController
{
    public function __construct(
        protected AuthService $auth,
        protected Validator $validator,
    ) {
    }

    public function login(): void
    {
        $this->view('pages/auth/login');
    }

    public function authenticate(): void
    {
        verify_csrf();

        $ok = $this->validator->validate($_POST, [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if (!$ok) {
            Flash::set('error', 'Проверьте введённые данные.');
            $this->redirect('/login');
        }

        if (!$this->auth->attempt((string) $_POST['email'], (string) $_POST['password'])) {
            Flash::set('error', 'Неверный email или пароль.');
            $this->redirect('/login');
        }

        Flash::set('success', 'Вы вошли.');
        $this->redirect(admin_path('posts'));
    }

    public function logout(): void
    {
        $this->auth->logout();
        Flash::set('success', 'Вы вышли.');
        $this->redirect('/login');
    }
}

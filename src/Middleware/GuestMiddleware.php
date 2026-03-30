<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\MiddlewareInterface;
use App\Core\Request;
use App\Core\Response;

class GuestMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!empty($_SESSION['user_id'])) {
            return Response::redirect(admin_path('posts'));
        }

        return $next($request);
    }
}

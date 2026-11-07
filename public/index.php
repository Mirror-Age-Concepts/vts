<?php

declare(strict_types=1);

/**
 * VTS Front Controller — all web and API traffic enters here.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use Vts\Core\Router;
use Vts\Core\SecurityHeaders;

SecurityHeaders::emit(config('app.env') === 'production');

// Note: CSRF enforcement happens in Router::dispatch() AFTER route resolution,
// so 404/405 responses are never gated behind a token check (Module 02).

$router = new Router();

require dirname(__DIR__) . '/app/routes.php';

$router->dispatch();

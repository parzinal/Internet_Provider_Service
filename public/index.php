<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\SecurityHeaders;

// When using PHP's built-in server with this file as router, let real static files be served directly.
if (PHP_SAPI === 'cli-server') {
	$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
	$publicRoot = realpath(__DIR__);

	if (is_string($requestPath) && $requestPath !== '/' && $publicRoot !== false) {
		$assetPath = realpath(__DIR__ . $requestPath);

		if (
			$assetPath !== false
			&& str_starts_with($assetPath, $publicRoot)
			&& is_file($assetPath)
		) {
			return false;
		}
	}
}

$router = require __DIR__ . '/../bootstrap/app.php';

SecurityHeaders::apply((array) config('security.headers', []));

$response = $router->dispatch(Request::capture());
$response->send();

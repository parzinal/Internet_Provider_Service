<?php

declare(strict_types=1);

require __DIR__ . '/autoload.php';
require __DIR__ . '/helpers.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\ErrorHandler;
use App\Core\Router;
use App\Core\Session;

Env::load(base_path('.env'));
Config::load(base_path('config'));

date_default_timezone_set((string) config('app.timezone', 'UTC'));

ErrorHandler::register((bool) config('app.debug', false));
Session::start((array) config('security.session'));
Database::connect((array) config('database'));

/** @var Router $router */
$router = require base_path('routes/web.php');

return $router;

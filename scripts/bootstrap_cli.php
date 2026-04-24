<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/autoload.php';
require __DIR__ . '/../bootstrap/helpers.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;

Env::load(base_path('.env'));
Config::load(base_path('config'));
date_default_timezone_set((string) config('app.timezone', 'UTC'));
Database::connect((array) config('database'));

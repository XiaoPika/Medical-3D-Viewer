<?php

declare(strict_types=1);

require __DIR__ . '/helpers.php';
require __DIR__ . '/autoload.php';
require __DIR__ . '/load_env.php';

loadEnv(dirname(__DIR__) . '/.env');

use App\Core\Application;

$config = require dirname(__DIR__) . '/config/app.php';
$routes = require dirname(__DIR__) . '/routes/web.php';

return new Application($config, $routes);

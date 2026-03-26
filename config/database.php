<?php

declare(strict_types=1);

$envDbHost = getenv('DB_HOST') ?: '127.0.0.1';
$envDbPort = (int) (getenv('DB_PORT') ?: 3306);
$envDbName = getenv('DB_NAME') ?: 'medical_3d';
$envDbUser = getenv('DB_USER') ?: 'root';
$envDbPass = getenv('DB_PASS') ?: '';

return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'host' => $envDbHost,
            'port' => $envDbPort,
            'database' => $envDbName,
            'username' => $envDbUser,
            'password' => $envDbPass,
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ],
    ],
];

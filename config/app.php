<?php

declare(strict_types=1);

$envAppName = getenv('APP_NAME') ?: '医学 3D 模型展示系统';
$envAppEnv = getenv('APP_ENV') ?: 'local';
$envAppDebug = strtolower((string) (getenv('APP_DEBUG') ?: 'true')) === 'true';
$envAppUrl = getenv('APP_URL') ?: 'http://localhost';
$envFrontUrl = getenv('APP_FRONT_URL') ?: $envAppUrl;
$envAdminUrl = getenv('APP_ADMIN_URL') ?: $envAppUrl;
$envAppTimezone = getenv('APP_TIMEZONE') ?: 'Asia/Shanghai';
$envSessionName = getenv('APP_SESSION_NAME') ?: 'MED3DSESSID';

return [
    'app' => [
        'name' => $envAppName,
        'env' => $envAppEnv,
        'debug' => $envAppDebug,
        'url' => $envAppUrl,
        'front_url' => $envFrontUrl,
        'admin_url' => $envAdminUrl,
        'timezone' => $envAppTimezone,
    ],
    'session' => [
        'name' => $envSessionName,
    ],
];

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap/load_env.php';
loadEnv(dirname(__DIR__) . '/.env');

$lockFile = dirname(__DIR__) . '/storage/installed.lock';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$isInstallRoute = strpos($requestUri, '/install') === 0;
$isInstalled = file_exists($lockFile) && filesize($lockFile) > 0;

if (!$isInstalled && !$isInstallRoute) {
    $scheme = 'http';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $scheme = 'https';
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');

    $configFrontUrl = rtrim((string) (getenv('APP_FRONT_URL') ?: getenv('APP_URL') ?: ''), '/');
    $configAdminUrl = rtrim((string) (getenv('APP_ADMIN_URL') ?: ''), '/');

    $frontPort = '';
    $adminPort = '';
    if ($configFrontUrl !== '' && preg_match('/:(\d+)$/', $configFrontUrl, $m)) {
        $frontPort = $m[1];
    }
    if ($configAdminUrl !== '' && preg_match('/:(\d+)$/', $configAdminUrl, $m)) {
        $adminPort = $m[1];
    }

    if ($adminPort !== '' && $frontPort !== '' && $adminPort !== $frontPort) {
        $hostNoPort = preg_replace('/:\d+$/', '', $host);
        $currentPort = '';
        if (preg_match('/:(\d+)$/', $host, $m)) {
            $currentPort = $m[1];
        }
        if ($currentPort === $adminPort) {
            $host = $hostNoPort . ':' . $frontPort;
        }
    }

    $frontInstallUrl = $scheme . '://' . $host . '/install/';
    header('Location: ' . $frontInstallUrl);
    exit;
}

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$app->run();

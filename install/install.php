<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
$lockFile = $rootPath . '/storage/installed.lock';

require_once $rootPath . '/bootstrap/load_env.php';
loadEnv($rootPath . '/.env');

$defaultFrontUrl = getenv('APP_FRONT_URL') ?: (getenv('APP_URL') ?: 'http://localhost:8098');
$defaultAdminUrl = getenv('APP_ADMIN_URL') ?: 'http://localhost:8099';
$defaultDbHost = getenv('DB_HOST') ?: '127.0.0.1';
$defaultDbPort = getenv('DB_PORT') ?: '3306';
$defaultDbName = getenv('DB_NAME') ?: 'medical3d';
$defaultDbUser = getenv('DB_USER') ?: 'medical3d';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /install/');
    exit;
}

if (is_file($lockFile) && filesize($lockFile) > 0) {
    header('Location: ' . rtrim($defaultAdminUrl, '/') . '/admin/login');
    exit;
}

$input = static function (string $key, string $default = ''): string {
    return trim((string) ($_POST[$key] ?? $default));
};

$appName = $input('app_name', 'Medical 3D Case Viewer');
$appUrl = rtrim($input('app_url', $defaultFrontUrl), '/');
$adminUrl = rtrim($input('admin_url', $defaultAdminUrl), '/');
$dbHost = $input('db_host', $defaultDbHost);
$dbPort = $input('db_port', $defaultDbPort);
$dbName = $input('db_name', $defaultDbName);
$dbUser = $input('db_user', $defaultDbUser);
$dbPass = $input('db_pass');
$adminUser = $input('admin_user', 'admin');
$adminPass = $input('admin_pass', '');

$errors = [];

if ($appName === '') {
    $errors[] = '站点名称不能为空。';
}

if ($appUrl === '') {
    $errors[] = '站点访问地址不能为空。';
}

if ($adminUrl === '') {
    $errors[] = '后台访问地址不能为空。';
}

if ($dbHost === '' || $dbName === '' || $dbUser === '') {
    $errors[] = '数据库连接信息不完整。';
}

if ($adminUser === '' || $adminPass === '') {
    $errors[] = '管理员用户名和密码不能为空。';
}

if ($errors !== []) {
    http_response_code(422);
    echo renderInstallErrorPage($errors);
    exit;
}

if (!is_writable($rootPath) && !is_writable($rootPath . '/.env')) {
    http_response_code(500);
    echo renderInstallErrorPage([
        '.env 无法写入，请先修复项目根目录或 .env 文件权限。',
    ]);
    exit;
}

if (!is_dir($rootPath . '/storage/sessions') || !is_writable($rootPath . '/storage/sessions')) {
    http_response_code(500);
    echo renderInstallErrorPage([
        'storage/sessions 不可写，请先修复会话目录权限。',
    ]);
    exit;
}

if (!is_dir($rootPath . '/storage/logs') || !is_writable($rootPath . '/storage/logs')) {
    http_response_code(500);
    echo renderInstallErrorPage([
        'storage/logs 不可写，请先修复日志目录权限。',
    ]);
    exit;
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $dbHost, $dbPort),
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $pdo->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        str_replace('`', '``', $dbName)
    ));
    $pdo->exec(sprintf('USE `%s`', str_replace('`', '``', $dbName)));

    $migrationFiles = glob($rootPath . '/database/migrations/*.sql') ?: [];
    sort($migrationFiles);

    foreach ($migrationFiles as $file) {
        $sql = file_get_contents($file);

        if ($sql === false || trim($sql) === '') {
            continue;
        }

        $pdo->exec($sql);
    }

    $checkStatement = $pdo->prepare('SELECT id FROM admin_users WHERE username = :username LIMIT 1');
    $checkStatement->execute(['username' => $adminUser]);
    $existingAdmin = $checkStatement->fetch();

    if ($existingAdmin === false) {
        $insertStatement = $pdo->prepare(
            'INSERT INTO admin_users (username, password_hash, nickname, status, created_at, updated_at) VALUES (:username, :password_hash, :nickname, :status, NOW(), NOW())'
        );
        $insertStatement->execute([
            'username' => $adminUser,
            'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            'nickname' => 'Administrator',
            'status' => 1,
        ]);
    }

    $envContent = implode("\n", [
        'APP_ENV=production',
        'APP_DEBUG=false',
        'APP_NAME=' . $appName,
        'APP_URL=' . $appUrl,
        'APP_FRONT_URL=' . $appUrl,
        'APP_ADMIN_URL=' . $adminUrl,
        'APP_TIMEZONE=Asia/Shanghai',
        'APP_SESSION_NAME=MED3DSESSID',
        '',
        'DB_HOST=' . $dbHost,
        'DB_PORT=' . $dbPort,
        'DB_NAME=' . $dbName,
        'DB_USER=' . $dbUser,
        'DB_PASS=' . $dbPass,
        '',
    ]);

    $envWriteResult = file_put_contents($rootPath . '/.env', $envContent);

    if ($envWriteResult === false) {
        throw new RuntimeException('.env 写入失败，请检查挂载与文件权限。');
    }

    if (!is_dir($rootPath . '/storage')) {
        mkdir($rootPath . '/storage', 0775, true);
    }

    $lockWriteResult = file_put_contents($lockFile, date('Y-m-d H:i:s'));

    if ($lockWriteResult === false) {
        throw new RuntimeException('installed.lock 写入失败，请检查 storage 目录权限。');
    }

    header('Location: ' . $adminUrl . '/admin/login?installed=1');
    exit;
} catch (Throwable $throwable) {
    http_response_code(500);
    echo renderInstallErrorPage([
        '安装失败：' . $throwable->getMessage(),
    ]);
    exit;
}

function renderInstallErrorPage(array $errors): string
{
    $items = '';

    foreach ($errors as $error) {
        $items .= '<li>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</li>';
    }

    return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>安装失败 - Medical 3D Case Viewer</title><link rel="icon" href="/favicon.ico" sizes="any"><style>body{font-family:Arial,sans-serif;background:#fff7ed;color:#7c2d12;padding:40px;} .box{max-width:760px;margin:0 auto;background:#fff;border:1px solid #fdba74;border-radius:12px;padding:24px;} a{color:#2563eb;text-decoration:none;}</style></head><body><div class="box"><h1>安装失败</h1><p>请修正以下问题后重新安装：</p><ul>' . $items . '</ul><p><a href="/install/">返回安装页</a></p></div></body></html>';
}

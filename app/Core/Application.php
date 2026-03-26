<?php

declare(strict_types=1);

namespace App\Core;

final class Application
{
    private $config;

    private $routes;

    public function __construct(array $config, array $routes)
    {
        $this->config = $config;
        $this->routes = $routes;

        date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Shanghai'));
        session_name((string) ($config['session']['name'] ?? 'MED3DSESSID'));
    }

    public function run(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->cleanupInvalidSessionFile();
            session_start();
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
            echo '404 Not Found';
            return;
        }

        $response = call_user_func($handler, $this->config);

        if (is_string($response)) {
            header('Content-Type: text/html; charset=utf-8');
            echo $response;
        }
    }

    private function cleanupInvalidSessionFile(): void
    {
        $sessionName = session_name();
        $sessionId = (string) ($_COOKIE[$sessionName] ?? '');

        if ($sessionId === '' || preg_match('/^[a-zA-Z0-9,-]+$/', $sessionId) !== 1) {
            return;
        }

        $savePath = session_save_path();

        if ($savePath === '') {
            return;
        }

        $segments = explode(';', $savePath);
        $directory = $segments[count($segments) - 1] ?? '';
        $directory = trim($directory);

        if ($directory === '') {
            return;
        }

        $sessionFile = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sess_' . $sessionId;

        if (!is_file($sessionFile)) {
            return;
        }

        if (!is_readable($sessionFile) || !is_writable($sessionFile)) {
            @unlink($sessionFile);
            unset($_COOKIE[$sessionName]);
            setcookie($sessionName, '', time() - 3600, '/');
        }
    }
}

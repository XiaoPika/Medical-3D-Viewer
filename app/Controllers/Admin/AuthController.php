<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\View;
use App\Repositories\AdminUserRepository;
use App\Services\AuthService;

final class AuthController
{
    public function loginPage(array $config): string
    {
        $authService = $this->makeAuthService($config);

        if ($authService->check()) {
            header('Location: ' . current_admin_url('admin/cases'));
            return '';
        }

        return View::render('admin/auth/login', [
            'appName' => $config['app']['name'],
            'error' => $_SESSION['admin_auth_error'] ?? '',
        ]);
    }

    public function login(array $config): string
    {
        $authService = $this->makeAuthService($config);
        $result = $authService->attempt((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));

        if ($result['success'] === true) {
            unset($_SESSION['admin_auth_error']);
            header('Location: ' . current_admin_url('admin/cases'));
            return '';
        }

        $_SESSION['admin_auth_error'] = $result['message'];
        header('Location: ' . current_admin_url('admin/login'));
        return '';
    }

    public function logout(array $config): string
    {
        $authService = $this->makeAuthService($config);
        $authService->logout();
        header('Location: ' . current_admin_url('admin/login'));
        return '';
    }

    public function dashboard(array $config): string
    {
        header('Location: ' . current_admin_url('admin/cases'));
        return '';
    }

    private function makeAuthService(array $config): AuthService
    {
        $databaseConfig = require config_path('database.php');
        $database = new Database($databaseConfig);

        return new AuthService(new AdminUserRepository($database));
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AdminUserRepository;

final class AuthService
{
    private $adminUserRepository;

    public function __construct(AdminUserRepository $adminUserRepository)
    {
        $this->adminUserRepository = $adminUserRepository;
    }

    public function attempt(string $username, string $password): array
    {
        $username = trim($username);

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => '用户名和密码不能为空。',
            ];
        }

        $admin = $this->adminUserRepository->findByUsername($username);

        if ($admin === null) {
            return [
                'success' => false,
                'message' => '账号或密码错误。',
            ];
        }

        if ((int) $admin['status'] !== 1) {
            return [
                'success' => false,
                'message' => '账号已被禁用。',
            ];
        }

        if (!password_verify($password, (string) $admin['password_hash'])) {
            return [
                'success' => false,
                'message' => '账号或密码错误。',
            ];
        }

        $_SESSION['admin_auth'] = [
            'id' => (int) $admin['id'],
            'username' => (string) $admin['username'],
            'nickname' => (string) ($admin['nickname'] ?: $admin['username']),
            'logged_in_at' => date('Y-m-d H:i:s'),
        ];

        return [
            'success' => true,
            'message' => '登录成功。',
            'user' => $_SESSION['admin_auth'],
        ];
    }

    public function logout(): void
    {
        unset($_SESSION['admin_auth']);
    }

    public function user(): ?array
    {
        return isset($_SESSION['admin_auth']) && is_array($_SESSION['admin_auth'])
            ? $_SESSION['admin_auth']
            : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }
}

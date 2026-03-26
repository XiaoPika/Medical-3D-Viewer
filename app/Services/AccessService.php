<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AccessLogRepository;
use App\Repositories\CaseRepository;

final class AccessService
{
    private $caseRepository;

    private $accessLogRepository;

    private $securityConfig;

    public function __construct(CaseRepository $caseRepository, AccessLogRepository $accessLogRepository, array $securityConfig)
    {
        $this->caseRepository = $caseRepository;
        $this->accessLogRepository = $accessLogRepository;
        $this->securityConfig = $securityConfig;
    }

    public function findAccessibleCase(string $token): ?array
    {
        $resolved = $this->resolveCaseState($token);
        return $resolved['status'] === 'ok' ? $resolved['case'] : null;
    }

    public function resolveCaseState(string $token): array
    {
        $case = $this->caseRepository->findByToken($token);

        if ($case === null) {
            return ['status' => 'invalid', 'case' => null];
        }

        if (($case['status'] ?? '') === 'disabled') {
            return ['status' => 'disabled', 'case' => $case];
        }

        if (!empty($case['expires_at']) && strtotime((string) $case['expires_at']) < time()) {
            return ['status' => 'expired', 'case' => $case];
        }

        return ['status' => 'ok', 'case' => $case];
    }

    public function verify(string $token, array $input): array
    {
        $case = $this->findAccessibleCase($token);

        if ($case === null) {
            return ['success' => false, 'message' => '病例不存在或已失效。'];
        }

        $verifyMode = (string) ($case['verify_mode'] ?? 'none');

        if ($verifyMode === 'none') {
            $this->writeSession($token, $case);
            return ['success' => true, 'case' => $case];
        }

        if ($verifyMode === 'password') {
            if (!$this->verifyPassword($case, (string) ($input['verify_password'] ?? ''))) {
                $this->logAttempt($case, 'failed');
                return ['success' => false, 'message' => '访问密码错误。'];
            }
            $this->writeSession($token, $case);
            $this->logAttempt($case, 'success');
            return ['success' => true, 'case' => $case];
        }

        if ($verifyMode === 'patient_name') {
            $inputName = trim((string) ($input['patient_name'] ?? ''));
            $expectedName = trim((string) ($case['patient_name'] ?? ''));
            if ($inputName === '' || $inputName !== $expectedName) {
                $this->logAttempt($case, 'failed');
                return ['success' => false, 'message' => '患者姓名验证失败，请核对后重试。'];
            }
            $this->writeSession($token, $case);
            $this->logAttempt($case, 'success');
            return ['success' => true, 'case' => $case];
        }

        $this->writeSession($token, $case);
        return ['success' => true, 'case' => $case];
    }

    public function logViewed(array $case): void
    {
        $this->accessLogRepository->create([
            'case_id' => (int) $case['id'],
            'public_token' => (string) $case['public_token'],
            'ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'verify_result' => 'viewed',
            'verify_mode' => (string) $case['verify_mode'],
            'accessed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function check(string $token): bool
    {
        return isset($_SESSION[$this->sessionKey()][$token]);
    }

    private function writeSession(string $token, array $case): void
    {
        $_SESSION[$this->sessionKey()][$token] = [
            'case_id' => (int) $case['id'],
            'verified_at' => time(),
        ];
    }

    private function verifyPassword(array $case, string $password): bool
    {
        $hash = (string) ($case['verify_password_hash'] ?? '');
        return $hash !== '' && $password !== '' && password_verify($password, $hash);
    }

    private function logAttempt(array $case, string $result): void
    {
        $this->accessLogRepository->create([
            'case_id' => (int) $case['id'],
            'public_token' => (string) $case['public_token'],
            'ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'verify_result' => $result,
            'verify_mode' => (string) $case['verify_mode'],
            'accessed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function sessionKey(): string
    {
        return (string) ($this->securityConfig['access']['session_key'] ?? 'front_case_access');
    }
}

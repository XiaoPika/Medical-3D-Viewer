<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CaseRepository;

final class CaseService
{
    private $caseRepository;

    private $tokenService;

    public function __construct(CaseRepository $caseRepository, TokenService $tokenService)
    {
        $this->caseRepository = $caseRepository;
        $this->tokenService = $tokenService;
    }

    public function listCases(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        return $this->caseRepository->paginate($filters, $page, $perPage);
    }

    public function findCase(int $id): ?array
    {
        return $this->caseRepository->findById($id);
    }

    public function create(array $input, int $adminId): int
    {
        return $this->caseRepository->create($this->normalizePayload($input, $adminId, null));
    }

    public function update(int $id, array $input, int $adminId): void
    {
        $existing = $this->caseRepository->findById($id);
        if ($existing === null) {
            return;
        }

        $this->caseRepository->updateById($id, $this->normalizePayload($input, $adminId, $existing));
    }

    public function delete(int $id): void
    {
        $this->caseRepository->softDeleteById($id);
    }

    public function generateCaseNo(): string
    {
        do {
            $no = 'CASE-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while ($this->caseRepository->findByCaseNo($no) !== null);

        return $no;
    }

    private function normalizePayload(array $input, int $adminId, ?array $existing): array
    {
        $password = trim((string) ($input['verify_password'] ?? ''));
        $existingHash = $existing['verify_password_hash'] ?? null;

        $verifyMode = trim((string) ($input['verify_mode'] ?? 'password'));
        if (!in_array($verifyMode, ['none', 'password', 'patient_name'], true)) {
            $verifyMode = 'password';
        }

        if ($existing !== null) {
            $caseNo = (string) $existing['case_no'];
        } else {
            $caseNo = $this->generateCaseNo();
        }

        $expiresAt = trim((string) ($input['expires_at'] ?? ''));
        if ($expiresAt === '' && $existing === null) {
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 year'));
        } elseif ($expiresAt === '' && $existing !== null) {
            $expiresAt = (string) ($existing['expires_at'] ?? '');
        }
        if ($expiresAt !== '' && strpos($expiresAt, 'T') !== false) {
            $expiresAt = str_replace('T', ' ', $expiresAt);
            if (strlen($expiresAt) === 16) {
                $expiresAt .= ':00';
            }
        }

        return [
            'case_no' => $caseNo,
            'public_token' => $existing['public_token'] ?? $this->tokenService->generateCaseToken(),
            'title' => trim((string) ($input['title'] ?? '')),
            'patient_name' => trim((string) ($input['patient_name'] ?? '')),
            'patient_gender' => trim((string) ($input['patient_gender'] ?? '')),
            'patient_age' => ($input['patient_age'] ?? '') === '' ? null : (int) $input['patient_age'],
            'patient_birthdate' => trim((string) ($input['patient_birthdate'] ?? '')) ?: null,
            'patient_identifier' => null,
            'verify_mode' => $verifyMode,
            'verify_password_plain' => ($verifyMode === 'password' && $password !== '')
                ? $password
                : ($verifyMode === 'password' ? ($existing['verify_password_plain'] ?? null) : null),
            'verify_password_hash' => ($verifyMode === 'password' && $password !== '')
                ? password_hash($password, PASSWORD_DEFAULT)
                : ($verifyMode === 'password' ? $existingHash : null),
            'verify_answer_payload' => json_encode([
                'patient_name' => $verifyMode === 'patient_name',
            ]),
            'status' => trim((string) ($input['status'] ?? 'draft')),
            'description' => trim((string) ($input['description'] ?? '')) ?: null,
            'expires_at' => $expiresAt ?: null,
            'created_by' => $existing['created_by'] ?? $adminId,
        ];
    }
}

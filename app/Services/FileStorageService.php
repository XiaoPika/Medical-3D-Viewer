<?php

declare(strict_types=1);

namespace App\Services;

final class FileStorageService
{
    private $securityConfig;

    public function __construct(array $securityConfig)
    {
        $this->securityConfig = $securityConfig;
    }

    public function storeCaseModel(array $file, int $caseId): array
    {
        error_log('[file-storage] storeCaseModel start case_id=' . $caseId);

        if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            error_log('[file-storage] upload error code=' . (string) ($file['error'] ?? 'null'));
            throw new \RuntimeException('文件上传失败。');
        }

        $originalName = (string) ($file['name'] ?? '');
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = $this->securityConfig['upload']['allowed_extensions'];
        $maxSize = (int) $this->securityConfig['upload']['max_size'];
        $size = (int) ($file['size'] ?? 0);

        error_log('[file-storage] file meta=' . json_encode([
            'original_name' => $originalName,
            'extension' => $extension,
            'size' => $size,
            'tmp_name' => $file['tmp_name'] ?? null,
            'allowed_extensions' => $allowedExtensions,
            'max_size' => $maxSize,
        ], JSON_UNESCAPED_UNICODE));

        if (!in_array($extension, $allowedExtensions, true)) {
            error_log('[file-storage] invalid extension=' . $extension);
            throw new \RuntimeException('仅允许上传 STL 文件。');
        }

        if ($size <= 0 || $size > $maxSize) {
            error_log('[file-storage] invalid size=' . $size);
            throw new \RuntimeException('上传文件大小不合法。');
        }

        $caseDirectory = storage_path('uploads/cases/' . $caseId);
        error_log('[file-storage] case directory=' . $caseDirectory . ' exists=' . (is_dir($caseDirectory) ? '1' : '0'));

        if (!is_dir($caseDirectory) && !mkdir($caseDirectory, 0777, true) && !is_dir($caseDirectory)) {
            error_log('[file-storage] mkdir failed caseDirectory=' . $caseDirectory);
            throw new \RuntimeException('创建病例目录失败。');
        }

        $storedFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $absolutePath = $caseDirectory . DIRECTORY_SEPARATOR . $storedFilename;

        error_log('[file-storage] move target=' . $absolutePath . ' writable_dir=' . (is_writable($caseDirectory) ? '1' : '0') . ' tmp_exists=' . (is_uploaded_file((string) ($file['tmp_name'] ?? '')) ? '1' : '0'));

        if (!move_uploaded_file((string) $file['tmp_name'], $absolutePath)) {
            error_log('[file-storage] move_uploaded_file failed target=' . $absolutePath);
            throw new \RuntimeException('保存上传文件失败。');
        }

        error_log('[file-storage] file moved absolutePath=' . $absolutePath);

        return [
            'origin_filename' => $originalName,
            'file_path' => 'uploads/cases/' . $caseId . '/' . $storedFilename,
            'file_size' => $size,
            'mime_type' => (string) ($file['type'] ?? 'application/sla'),
        ];
    }

    public function ensureDirectory(string $relativeDirectory): string
    {
        $absoluteDirectory = storage_path($relativeDirectory);

        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0777, true) && !is_dir($absoluteDirectory)) {
            throw new \RuntimeException('创建目录失败：' . $relativeDirectory);
        }

        return $absoluteDirectory;
    }

    public function delete(string $relativePath): void
    {
        $absolutePath = storage_path($relativePath);

        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}

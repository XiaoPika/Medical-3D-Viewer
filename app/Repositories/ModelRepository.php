<?php

declare(strict_types=1);

namespace App\Repositories;

final class ModelRepository extends BaseRepository
{
    public function findNextPending(int $maxAttempts): ?array
    {
        $sql = 'SELECT * FROM case_models WHERE is_enabled = 1 AND process_status = :process_status AND process_attempts < :max_attempts ORDER BY id ASC LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->bindValue(':process_status', 'pending');
        $statement->bindValue(':max_attempts', $maxAttempts, \PDO::PARAM_INT);
        $statement->execute();

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function findById(int $modelId): ?array
    {
        $sql = 'SELECT * FROM case_models WHERE id = :id LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['id' => $modelId]);
        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function findEnabledByIdAndCaseId(int $modelId, int $caseId): ?array
    {
        $sql = 'SELECT * FROM case_models WHERE id = :id AND case_id = :case_id AND is_enabled = 1 AND process_status = :process_status LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $modelId,
            'case_id' => $caseId,
            'process_status' => 'ready',
        ]);

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO case_models (case_id, origin_filename, display_name, file_path, display_file_path, display_file_size, display_mime_type, display_format, source_checksum, file_size, mime_type, sort_order, color_hex, opacity, is_visible_default, is_enabled, process_status, process_error, process_attempts, processed_at) VALUES (:case_id, :origin_filename, :display_name, :file_path, :display_file_path, :display_file_size, :display_mime_type, :display_format, :source_checksum, :file_size, :mime_type, :sort_order, :color_hex, :opacity, :is_visible_default, :is_enabled, :process_status, :process_error, :process_attempts, :processed_at)';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'case_id' => $data['case_id'],
            'origin_filename' => $data['origin_filename'],
            'display_name' => $data['display_name'],
            'file_path' => $data['file_path'],
            'display_file_path' => $data['display_file_path'],
            'display_file_size' => $data['display_file_size'],
            'display_mime_type' => $data['display_mime_type'],
            'display_format' => $data['display_format'],
            'source_checksum' => $data['source_checksum'],
            'file_size' => $data['file_size'],
            'mime_type' => $data['mime_type'],
            'sort_order' => $data['sort_order'],
            'color_hex' => $data['color_hex'],
            'opacity' => $data['opacity'],
            'is_visible_default' => $data['is_visible_default'],
            'is_enabled' => $data['is_enabled'],
            'process_status' => $data['process_status'],
            'process_error' => $data['process_error'],
            'process_attempts' => $data['process_attempts'],
            'processed_at' => $data['processed_at'],
        ]);

        return (int) $this->connection()->lastInsertId();
    }

    public function updateById(int $id, array $data): void
    {
        $sql = 'UPDATE case_models SET display_name = :display_name, sort_order = :sort_order, color_hex = :color_hex, opacity = :opacity, is_visible_default = :is_visible_default WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'display_name' => $data['display_name'],
            'sort_order' => $data['sort_order'],
            'color_hex' => $data['color_hex'],
            'opacity' => $data['opacity'],
            'is_visible_default' => $data['is_visible_default'],
        ]);
    }

    public function deleteById(int $id): void
    {
        $sql = 'DELETE FROM case_models WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['id' => $id]);
    }

    public function markProcessing(int $id): void
    {
        $sql = 'UPDATE case_models SET process_status = :process_status, process_error = NULL, process_attempts = process_attempts + 1 WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'process_status' => 'processing',
        ]);
    }

    public function markReady(int $id, array $payload): void
    {
        $sql = 'UPDATE case_models SET display_file_path = :display_file_path, display_file_size = :display_file_size, display_mime_type = :display_mime_type, display_format = :display_format, process_status = :process_status, process_error = NULL, processed_at = :processed_at WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'display_file_path' => $payload['display_file_path'],
            'display_file_size' => $payload['display_file_size'],
            'display_mime_type' => $payload['display_mime_type'],
            'display_format' => $payload['display_format'],
            'process_status' => 'ready',
            'processed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function markFailed(int $id, string $error): void
    {
        $sql = 'UPDATE case_models SET process_status = :process_status, process_error = :process_error, processed_at = NULL WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'process_status' => 'failed',
            'process_error' => $error,
        ]);
    }

    public function resetToPending(int $id): void
    {
        $sql = 'UPDATE case_models SET display_file_path = NULL, display_file_size = 0, display_mime_type = :display_mime_type, display_format = :display_format, process_status = :process_status, process_error = NULL, process_attempts = 0, processed_at = NULL WHERE id = :id';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'display_mime_type' => 'application/octet-stream',
            'display_format' => 'glb',
            'process_status' => 'pending',
        ]);
    }

    public function findEnabledByCaseId(int $caseId): array
    {
        $sql = 'SELECT * FROM case_models WHERE case_id = :case_id AND is_enabled = 1 ORDER BY sort_order ASC, id ASC';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['case_id' => $caseId]);

        return $statement->fetchAll();
    }

    public function findByCaseId(int $caseId): array
    {
        $sql = 'SELECT * FROM case_models WHERE case_id = :case_id ORDER BY sort_order ASC, id ASC';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['case_id' => $caseId]);

        return $statement->fetchAll();
    }

    public function findReadyByCaseId(int $caseId): array
    {
        $sql = 'SELECT * FROM case_models WHERE case_id = :case_id AND is_enabled = 1 AND process_status = :process_status ORDER BY sort_order ASC, id ASC';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'case_id' => $caseId,
            'process_status' => 'ready',
        ]);

        return $statement->fetchAll();
    }
}

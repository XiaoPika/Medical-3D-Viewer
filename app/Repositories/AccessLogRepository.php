<?php

declare(strict_types=1);

namespace App\Repositories;

final class AccessLogRepository extends BaseRepository
{
    public function create(array $data): int
    {
        $sql = 'INSERT INTO access_logs (case_id, public_token, ip_address, user_agent, verify_result, verify_mode, accessed_at) VALUES (:case_id, :public_token, :ip_address, :user_agent, :verify_result, :verify_mode, :accessed_at)';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'case_id' => $data['case_id'],
            'public_token' => $data['public_token'],
            'ip_address' => $data['ip_address'],
            'user_agent' => $data['user_agent'],
            'verify_result' => $data['verify_result'],
            'verify_mode' => $data['verify_mode'],
            'accessed_at' => $data['accessed_at'],
        ]);

        return (int) $this->connection()->lastInsertId();
    }
}

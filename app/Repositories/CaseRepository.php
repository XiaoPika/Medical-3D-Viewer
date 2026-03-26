<?php

declare(strict_types=1);

namespace App\Repositories;

final class CaseRepository extends BaseRepository
{
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $where = ['c.deleted_at IS NULL'];
        $params = [];

        $patientName = trim((string) ($filters['patient_name'] ?? ''));
        if ($patientName !== '') {
            $where[] = 'c.patient_name LIKE :patient_name';
            $params['patient_name'] = '%' . $patientName . '%';
        }

        $createdFrom = trim((string) ($filters['created_from'] ?? ''));
        if ($createdFrom !== '') {
            $where[] = 'DATE(c.created_at) >= :created_from';
            $params['created_from'] = $createdFrom;
        }

        $createdTo = trim((string) ($filters['created_to'] ?? ''));
        if ($createdTo !== '') {
            $where[] = 'DATE(c.created_at) <= :created_to';
            $params['created_to'] = $createdTo;
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) AS total FROM cases c WHERE {$whereSql}";
        $countStatement = $this->connection()->prepare($countSql);
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();

        $sql = "SELECT c.id, c.case_no, c.public_token, c.title, c.patient_name, c.verify_mode, c.verify_password_plain, c.status, c.created_at,
                       COUNT(al.id) AS access_count,
                       MAX(al.accessed_at) AS last_accessed_at,
                       MAX(al.ip_address) AS last_ip
                 FROM cases c
                 LEFT JOIN access_logs al ON al.case_id = c.id AND al.verify_result = 'viewed'
                 WHERE {$whereSql}
                 GROUP BY c.id
                 ORDER BY c.id DESC
                 LIMIT :limit OFFSET :offset";
        $statement = $this->connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT * FROM cases WHERE id = :id AND deleted_at IS NULL LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function findByToken(string $token): ?array
    {
        $sql = 'SELECT * FROM cases WHERE public_token = :token AND deleted_at IS NULL LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['token' => $token]);

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function findByCaseNo(string $caseNo): ?array
    {
        $sql = 'SELECT id FROM cases WHERE case_no = :case_no AND deleted_at IS NULL LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['case_no' => $caseNo]);

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO cases (case_no, public_token, title, patient_name, patient_gender, patient_age, patient_birthdate, patient_identifier, verify_mode, verify_password_plain, verify_password_hash, verify_answer_payload, status, description, expires_at, created_by) VALUES (:case_no, :public_token, :title, :patient_name, :patient_gender, :patient_age, :patient_birthdate, :patient_identifier, :verify_mode, :verify_password_plain, :verify_password_hash, :verify_answer_payload, :status, :description, :expires_at, :created_by)';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'case_no' => $data['case_no'],
            'public_token' => $data['public_token'],
            'title' => $data['title'],
            'patient_name' => $data['patient_name'],
            'patient_gender' => $data['patient_gender'],
            'patient_age' => $data['patient_age'],
            'patient_birthdate' => $data['patient_birthdate'],
            'patient_identifier' => $data['patient_identifier'],
            'verify_mode' => $data['verify_mode'],
            'verify_password_plain' => $data['verify_password_plain'] ?? null,
            'verify_password_hash' => $data['verify_password_hash'],
            'verify_answer_payload' => $data['verify_answer_payload'],
            'status' => $data['status'],
            'description' => $data['description'],
            'expires_at' => $data['expires_at'],
            'created_by' => $data['created_by'],
        ]);

        return (int) $this->connection()->lastInsertId();
    }

    public function updateById(int $id, array $data): void
    {
        $sql = 'UPDATE cases SET case_no = :case_no, title = :title, patient_name = :patient_name, patient_gender = :patient_gender, patient_age = :patient_age, patient_birthdate = :patient_birthdate, patient_identifier = :patient_identifier, verify_mode = :verify_mode, verify_password_plain = :verify_password_plain, verify_password_hash = :verify_password_hash, verify_answer_payload = :verify_answer_payload, status = :status, description = :description, expires_at = :expires_at WHERE id = :id AND deleted_at IS NULL';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'case_no' => $data['case_no'],
            'title' => $data['title'],
            'patient_name' => $data['patient_name'],
            'patient_gender' => $data['patient_gender'],
            'patient_age' => $data['patient_age'],
            'patient_birthdate' => $data['patient_birthdate'],
            'patient_identifier' => $data['patient_identifier'],
            'verify_mode' => $data['verify_mode'],
            'verify_password_plain' => $data['verify_password_plain'] ?? null,
            'verify_password_hash' => $data['verify_password_hash'],
            'verify_answer_payload' => $data['verify_answer_payload'],
            'status' => $data['status'],
            'description' => $data['description'],
            'expires_at' => $data['expires_at'],
        ]);
    }

    public function softDeleteById(int $id): void
    {
        $sql = 'UPDATE cases SET deleted_at = NOW(), status = :status WHERE id = :id AND deleted_at IS NULL';
        $statement = $this->connection()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'status' => 'disabled',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

final class AdminUserRepository extends BaseRepository
{
    public function findByUsername(string $username): ?array
    {
        $sql = 'SELECT * FROM admin_users WHERE username = :username AND deleted_at IS NULL LIMIT 1';
        $statement = $this->connection()->prepare($sql);
        $statement->execute(['username' => $username]);

        $result = $statement->fetch();

        return $result === false ? null : $result;
    }
}

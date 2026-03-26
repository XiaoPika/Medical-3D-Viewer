<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

abstract class BaseRepository
{
    protected $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    protected function connection(): PDO
    {
        return $this->database->connection();
    }
}

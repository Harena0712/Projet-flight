<?php

namespace App\Database;

use PDO;

abstract class Seeder
{
    public function __construct(protected PDO $db) {}

    abstract public function run(): void;

    // Équivalent de insertBatch() de CodeIgniter
    protected function insertBatch(string $table, array $rows): void
    {
        if (!$rows) return;
        $cols = array_keys($rows[0]);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $cols),
            implode(', ', array_fill(0, count($cols), '?'))
        );
        $stmt = $this->db->prepare($sql);
        foreach ($rows as $row) {
            $stmt->execute(array_values($row));
        }
    }
}

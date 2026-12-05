<?php

namespace App\Database;

use PDO;

abstract class Migration
{
    public function __construct(protected PDO $db) {}

    abstract public function up(): void;
    abstract public function down(): void;
}

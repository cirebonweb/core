<?php

declare(strict_types=1);

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class BuatUserAuthEpoch extends Migration
{
    public function up(): void
    {
        $table = $this->db->prefixTable('user_auth_epoch');
        if ($this->db !== db_connect() || $this->db->DBDriver !== 'MySQLi'
            || ! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $table)
            || ! $this->db->query("CREATE TABLE `{$table}` (
                user_id INT UNSIGNED NOT NULL PRIMARY KEY,
                epoch BIGINT UNSIGNED NOT NULL CHECK (epoch > 0)
            ) ENGINE=InnoDB")) {
            throw new RuntimeException('Could not create the CORE authentication fence.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Retain the authentication fence and migration ledger.');
    }
}
<?php

declare(strict_types=1);

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class BuatLogProfil extends Migration
{
    public function up(): void
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            throw new RuntimeException('log_profil migration requires MySQLi.');
        }
        $name = $this->db->prefixTable('log_profil');
        if (! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
            throw new RuntimeException('Unsupported log_profil table name.');
        }

        if (! $this->db->query("CREATE TABLE `{$name}` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            username VARCHAR(30) NULL,
            aksi VARCHAR(48) NOT NULL,
            keterangan VARCHAR(500) NOT NULL,
            ubah_userid INT UNSIGNED NULL,
            ubah_username VARCHAR(30) NULL,
            created_at DATETIME(6) NOT NULL,
            PRIMARY KEY (id),
            KEY log_profil_target_time (user_id, created_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin")) {
            throw new RuntimeException('Could not create log_profil.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Retain log_profil and its migration ledger.');
    }
}
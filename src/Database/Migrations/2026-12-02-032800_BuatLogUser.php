<?php

declare(strict_types=1);

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class BuatLogUser extends Migration
{
    public function up(): void
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            throw new RuntimeException('log_user migration requires MySQLi.');
        }
        $name = $this->db->prefixTable('log_user');
        if (! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
            throw new RuntimeException('Unsupported log_user table name.');
        }

        // Deliberately no IF NOT EXISTS: a name collision must not mark this migration as applied.
        if (! $this->db->query("CREATE TABLE `{$name}` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            username VARCHAR(30) NULL,
            aksi VARCHAR(48) NOT NULL,
            keterangan VARCHAR(500) NULL,
            sebelum JSON NULL,
            sesudah JSON NULL,
            versi SMALLINT UNSIGNED NOT NULL,
            ubah_userid INT UNSIGNED NULL,
            ubah_username VARCHAR(30) NULL,
            created_at DATETIME(6) NOT NULL,
            PRIMARY KEY (id),
            KEY log_user_target_time (user_id, created_at, id),
            KEY log_user_time (created_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin")) {
            throw new RuntimeException('Could not create log_user.');
        }
    }

    public function down(): void
    {
        // Roll back deployment by disabling writes and retaining both data and migration ledger.
        throw new RuntimeException('log_user is retained; disable audit instead of rolling back this migration.');
    }
}
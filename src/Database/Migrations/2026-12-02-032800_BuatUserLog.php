<?php

declare(strict_types=1);

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class BuatUserLog extends Migration
{
    public function up(): void
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            throw new RuntimeException('user_log migration requires MySQLi.');
        }
        $name = $this->db->prefixTable('user_log');
        if (! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
            throw new RuntimeException('Unsupported user_log table name.');
        }

        // Deliberately no IF NOT EXISTS: a name collision must not mark this migration as applied.
        if (! $this->db->query("CREATE TABLE `{$name}` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            actor_user_id INT UNSIGNED NULL,
            actor_type VARCHAR(16) NOT NULL,
            action VARCHAR(48) NOT NULL,
            created_at DATETIME(6) NOT NULL,
            payload_version SMALLINT UNSIGNED NOT NULL,
            before_data JSON NULL,
            after_data JSON NULL,
            PRIMARY KEY (id),
            KEY user_log_target_time (user_id, created_at, id),
            KEY user_log_time (created_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin")) {
            throw new RuntimeException('Could not create user_log.');
        }
    }

    public function down(): void
    {
        // Roll back deployment by disabling writes and retaining both data and migration ledger.
        throw new RuntimeException('user_log is retained; disable audit instead of rolling back this migration.');
    }
}
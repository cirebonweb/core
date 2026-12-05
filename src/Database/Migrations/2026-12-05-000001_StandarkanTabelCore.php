<?php

declare(strict_types=1);

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class StandarkanTabelCore extends Migration
{
    public function up(): void
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            throw new RuntimeException('CORE database standardization requires MySQLi.');
        }

        $profile = $this->table('user_profil');
        $session = $this->table('auth_sesi');
        $email = $this->table('log_email');
        $legacy = $this->table('user_log');
        $audit = $this->table('log_user');
        $profileLog = $this->table('log_profil');

        // Preflight all tables before the first DDL. Run with application writers stopped.
        foreach ([$audit, $profileLog] as $table) {
            if ($this->db->query('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table])->getRowArray() !== null) {
                throw new RuntimeException("CORE migration destination already exists: {$table}.");
            }
        }
        $this->assertTimes($profile, ['dibuat' => 'NO', 'dirubah' => 'NO'], ['created_at', 'updated_at']);
        $this->assertTimes($session, ['dibuat' => 'YES'], ['created_at']);
        $this->assertTimes($email, ['dibuat' => 'YES'], ['created_at']);
        $this->assertLegacyLog($legacy);

        $this->ddl("ALTER TABLE `{$profile}` CHANGE dibuat created_at DATETIME NOT NULL, CHANGE dirubah updated_at DATETIME NOT NULL");
        $this->ddl("ALTER TABLE `{$session}` CHANGE dibuat created_at DATETIME NULL");
        $this->ddl("ALTER TABLE `{$email}` CHANGE dibuat created_at DATETIME NULL");
        $this->ddl("ALTER TABLE `{$legacy}`
            ADD username VARCHAR(30) NULL AFTER user_id,
            CHANGE action aksi VARCHAR(48) NOT NULL AFTER username,
            ADD keterangan VARCHAR(500) NULL AFTER aksi,
            CHANGE before_data sebelum JSON NULL AFTER keterangan,
            CHANGE after_data sesudah JSON NULL AFTER sebelum,
            CHANGE payload_version versi SMALLINT UNSIGNED NOT NULL AFTER sesudah,
            CHANGE actor_user_id ubah_userid INT UNSIGNED NULL AFTER versi,
            ADD ubah_username VARCHAR(30) NULL AFTER ubah_userid,
            DROP COLUMN actor_type,
            DROP INDEX user_log_target_time, DROP INDEX user_log_time,
            ADD INDEX log_user_target_time (user_id, created_at, id),
            ADD INDEX log_user_time (created_at, id),
            RENAME TO `{$audit}`");
        $this->ddl("CREATE TABLE `{$profileLog}` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin");
    }

    public function down(): void
    {
        throw new RuntimeException('Retain CORE log history and migration ledger; restore a verified pre-upgrade backup if needed.');
    }

    private function table(string $name): string
    {
        $table = $this->db->prefixTable($name);
        if (! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $table)) {
            throw new RuntimeException('Unsupported CORE table name.');
        }

        return $table;
    }

    private function columns(string $table): array
    {
        return array_column($this->db->query(
            'SELECT c.*, t.ENGINE FROM information_schema.COLUMNS c JOIN information_schema.TABLES t'
            . ' USING (TABLE_SCHEMA, TABLE_NAME) WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ?',
            [$table],
        )->getResultArray(), null, 'COLUMN_NAME');
    }

    private function assertTimes(string $table, array $old, array $new): void
    {
        $columns = $this->columns($table);
        foreach ($old as $name => $nullable) {
            $column = $columns[$name] ?? [];
            if (($column['DATA_TYPE'] ?? null) !== 'datetime' || (int) $column['DATETIME_PRECISION'] !== 0
                || $column['IS_NULLABLE'] !== $nullable || $column['EXTRA'] !== ''
                || ! in_array($column['COLUMN_DEFAULT'], [null, 'NULL'], true)
                || $column['COLUMN_COMMENT'] !== '') {
                throw new RuntimeException("Unexpected CORE timestamp definition: {$table}.{$name}.");
            }
        }
        foreach ($new as $name) {
            if (isset($columns[$name])) {
                throw new RuntimeException("CORE migration column already exists: {$table}.{$name}.");
            }
        }
    }

    private function assertLegacyLog(string $table): void
    {
        $columns = $this->columns($table);
        $expected = [
            'id' => ['bigint', 'NO'], 'user_id' => ['int', 'NO'], 'actor_user_id' => ['int', 'YES'],
            'actor_type' => ['varchar', 'NO', 16], 'action' => ['varchar', 'NO', 48],
            'created_at' => ['datetime', 'NO', 6], 'payload_version' => ['smallint', 'NO'],
            'before_data' => ['json', 'YES'], 'after_data' => ['json', 'YES'],
        ];
        $maria = stripos($this->db->getVersion(), 'MariaDB') !== false;
        $checks = $maria ? array_column($this->db->query(
            'SELECT CONSTRAINT_NAME, CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS'
            . ' WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table],
        )->getResultArray(), 'CHECK_CLAUSE', 'CONSTRAINT_NAME') : [];
        if (count($columns) !== count($expected)) {
            throw new RuntimeException('Unexpected legacy user_log columns.');
        }
        foreach ($expected as $name => [$type, $nullable]) {
            $column = $columns[$name] ?? [];
            $actualType = $column['DATA_TYPE'] ?? null;
            $matches = $actualType === $type || ($type === 'json' && $maria && $actualType === 'longtext'
                && str_replace('`', '', strtolower($checks[$name] ?? '')) === "json_valid({$name})");
            $size = $expected[$name][2] ?? null;
            if (! $matches || $column['ENGINE'] !== 'InnoDB' || $column['IS_NULLABLE'] !== $nullable
                || (in_array($type, ['bigint', 'int', 'smallint'], true) && ! str_contains($column['COLUMN_TYPE'], 'unsigned'))
                || ($size !== null && (int) $column[$type === 'datetime' ? 'DATETIME_PRECISION' : 'CHARACTER_MAXIMUM_LENGTH'] !== $size)
                || $column['EXTRA'] !== ($name === 'id' ? 'auto_increment' : '')) {
                throw new RuntimeException("Unexpected legacy user_log column definition: {$name}.");
            }
        }
        $indexes = [];
        foreach ($this->db->query('SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table])->getResultArray() as $row) {
            $indexes[$row['INDEX_NAME']][] = $row['COLUMN_NAME'];
        }
        if ($indexes !== ['PRIMARY' => ['id'], 'user_log_target_time' => ['user_id', 'created_at', 'id'],
            'user_log_time' => ['created_at', 'id']]) {
            throw new RuntimeException('Unexpected legacy user_log indexes.');
        }
        $dependency = $this->db->query('SELECT 1 FROM information_schema.KEY_COLUMN_USAGE'
            . ' WHERE (TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL)'
            . ' OR (REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = ?) LIMIT 1', [$table, $table])->getRowArray();
        $trigger = $this->db->query('SELECT 1 FROM information_schema.TRIGGERS'
            . ' WHERE EVENT_OBJECT_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = ? LIMIT 1', [$table])->getRowArray();
        if ($dependency !== null || $trigger !== null) {
            throw new RuntimeException('Unexpected foreign key or trigger on legacy user_log.');
        }

        // The only legacy CORE writer recorded user actors. Other types need provenance review.
        if ($this->db->query("SELECT 1 FROM `{$table}` WHERE BINARY actor_type <> 'user' LIMIT 1")->getRowArray() !== null) {
            throw new RuntimeException('Unsupported historical user_log actor_type; review provenance before migrating.');
        }
    }

    private function ddl(string $sql): void
    {
        if ($this->db->query($sql) !== true) {
            throw new RuntimeException('CORE migration DDL failed; inspect schema and ledger before retrying.');
        }
    }
}
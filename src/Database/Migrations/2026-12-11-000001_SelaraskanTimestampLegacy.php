<?php

namespace Cirebonweb\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class SelaraskanTimestampLegacy extends Migration
{
    public function up(): void
    {
        $tables = [
            'user_profil' => ['dibuat' => ['created_at', false], 'dirubah' => ['updated_at', false]],
            'auth_sesi'   => ['dibuat' => ['created_at', true]],
            'log_email'   => ['dibuat' => ['created_at', true]],
        ];
        $changes = [];

        // Validate each pair before any DDL; MariaDB/MySQL DDL can commit independently.
        foreach ($tables as $table => $columns) {
            if (! $this->db->tableExists($table)) {
                throw new RuntimeException("Tabel {$table} tidak ditemukan; periksa migrasi pembuat tabel.");
            }

            $fields = array_flip($this->db->getFieldNames($table));
            foreach ($columns as $legacy => [$current, $nullable]) {
                $hasLegacy = isset($fields[$legacy]);
                $hasCurrent = isset($fields[$current]);

                if ($hasLegacy === $hasCurrent) {
                    throw new RuntimeException("Skema ambigu pada {$table}: harus ada tepat satu dari {$legacy} atau {$current}.");
                }

                if ($hasLegacy) {
                    $changes[$table][$legacy] = ['name' => $current, 'type' => 'DATETIME', 'null' => $nullable];
                }
            }
        }

        foreach ($changes as $table => $columns) {
            if (! $this->forge->modifyColumn($table, $columns)) {
                throw new RuntimeException("Gagal menyelaraskan timestamp pada {$table}.");
            }
        }
    }

    public function down(): void
    {
        // Fresh and partially upgraded installations cannot be distinguished after up().
        throw new RuntimeException('Pulihkan snapshot skema dan data pra-upgrade bersama versi kode/aset yang cocok.');
    }
}
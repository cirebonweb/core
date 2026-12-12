<?php

namespace Cirebonweb\Libraries;

use Cirebonweb\Models\AuthSesiModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Session\Handlers\DatabaseHandler;
use CodeIgniter\Shield\Models\RememberModel;
use Config\Services;
use RuntimeException;

class AuthSesiLibrari
{
    public function logoutPerangkatLain(int $userId): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
            throw new RuntimeException('Sesi pemanggil tidak tersedia.');
        }

        $this->cabutSesi($userId, session_name() . ':' . session_id());
    }

    /** Optional status write for the same target, inside the revocation transaction. */
    public function logoutGlobal(int $userId, ?callable $simpanStatus = null): void
    {
        $this->cabutSesi($userId, null, $simpanStatus);
    }

    /** V2 account writer: lock actor and target before the callback and revoke sessions atomically. */
    public function logoutGlobalForAccountAdministration(int $actorId, int $userId, callable $simpanStatus): void
    {
        $this->cabutSesi($userId, null, $simpanStatus, $actorId);
    }

    private function cabutSesi(int $userId, ?string $kecuali, ?callable $simpanStatus = null, ?int $actorId = null): void
    {
        $db = db_connect();
        $config = config('Session');
        $sesi = new AuthSesiModel();
        $remember = model(RememberModel::class);
        $users = auth()->getProvider();
        if ($userId < 1 || $db->DBDriver !== 'MySQLi' || $config->driver !== DatabaseHandler::class
            || $config->savePath !== $sesi->table || db_connect($config->DBGroup) !== $db
            || $sesi->db !== $db || $remember->db !== $db || $users->db !== $db
            || $db->transDepth !== 0 || ! $db->transStatus() || ! $db->transBegin()) {
            throw new RuntimeException('Pencabutan sesi memerlukan penyimpanan database CORE bersama.');
        }

        try {
            foreach ([$sesi->table, $remember->table, $users->table] as $table) {
                $info = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    [$db->prefixTable($table)]);
                if ($info === false || strtolower($info->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
                    throw new RuntimeException('Pencabutan sesi memerlukan tabel InnoDB.');
                }
            }

            // V2 account administration locks both users before reading either account.
            if ($actorId !== null) {
                if ($actorId < 1 || $actorId === $userId || $simpanStatus === null) {
                    throw new RuntimeException('Invalid account administration context.');
                }
                $table = $db->protectIdentifiers($users->table, true);
                $ids = [$actorId, $userId];
                sort($ids, SORT_NUMERIC);
                foreach ($ids as $id) {
                    $row = $db->query("SELECT id FROM {$table} WHERE id = ? FOR UPDATE", [$id]);
                    if ($row === false || $row->getNumRows() !== 1) {
                        throw new RuntimeException('Account lock failed.');
                    }
                }
            }

            $user = $users->findById($userId);
            if ($user === null || ($simpanStatus !== null && ! $simpanStatus($user))) {
                throw new RuntimeException('Akun tidak ditemukan atau status gagal disimpan.');
            }

            $sesi->where('user_id', $userId);
            if ($kecuali !== null) {
                $sesi->where('id !=', $kecuali);
            }
            if (! $sesi->delete()) {
                throw new RuntimeException('Gagal menghapus sesi akun.');
            }
            $remember->purgeRememberTokens($user);
            if ($kecuali !== null && ! $sesi->where('user_id', $userId)->update($kecuali, ['remember_id' => null])) {
                throw new RuntimeException('Gagal menyelaraskan metadata remember sesi pemanggil.');
            }
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Gagal menyelesaikan pencabutan sesi.');
            }
        } finally {
            if ($db->transDepth === 1) {
                $db->transRollback();
            }
        }
    }

    /**
     * Insert kolom kustom di tabel auth_sesi setelah dibuat.
     * @param int|null $rememberId ID dari auth_remember_tokens (jika ada).
     */
    public function insertAuthSesi(?int $rememberId): void
    {
        $sesiId = session_name() . ':' . session_id();
        $rememberId = $rememberId ?? null;
        // log_message('debug', "sesiId = {$sesiId}");

        $cacheKey = 'device_info';

        // Gunakan cache session jika tersedia
        if (session()->has($cacheKey)) {
            $deviceInfo = session($cacheKey);
        } else {
            $ua = Services::request()->getUserAgent();
            $uaString = strtolower((string) $ua);

            if ($ua->isRobot()) {
                $device = 'Robot';
            } elseif ($this->isTablet($uaString)) {
                $device = 'Tablet';
            } elseif ($ua->isMobile()) {
                $device = 'Mobile';
            } else {
                $device = 'Desktop';
            }

            $deviceInfo = [
                'perangkat' => $device ?? 'Null',
                'os'        => trim($ua->getPlatform()) ?? 'OS Null',
                'browser'   => trim($ua->getBrowser()) ?? 'Browser Null'
            ];

            // Simpan ke session untuk cache lokal
            session()->set($cacheKey, $deviceInfo);
        }

        $data = array_merge([
            'user_id'     => auth()->id(),
            'remember_id' => $rememberId,
            'created_at'      => Time::now(config('App')->appTimezone)->toDateTimeString()
        ], $deviceInfo);

        try {
            if (! (new AuthSesiModel())->update($sesiId, $data)) {
                log_message('error', 'Gagal menyimpan metadata sesi perangkat: ' . $sesiId);
            }
            // $affected = model('Auth/AuthSesiModel')->affectedRows(); // atau $model->builder()->affectedRows()
            // log_message('debug', "Update auth_sesi sukses untuk sesi {$sesiId}, affected rows: {$affected}, remember_id: {$rememberId}");
        } catch (\Throwable $e) {
            log_message('error', 'Gagal update auth_sesi: ' . $e->getMessage());
        }
    }

    /**
     * Deteksi tablet berdasarkan string User-Agent.
     */
    private function isTablet(string $uaString): bool
    {
        return (
            strpos($uaString, 'ipad') !== false ||
            strpos($uaString, 'tablet') !== false ||
            strpos($uaString, 'nexus 7') !== false ||
            strpos($uaString, 'galaxy tab') !== false ||
            strpos($uaString, 'kindle') !== false
        );
    }
}
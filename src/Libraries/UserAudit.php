<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

final class UserAudit
{
    public const GROUP_CHANGED = 'groups.changed';
    public const PERMISSION_CHANGED = 'permissions.changed';
    public const GRANTS_CHANGED = 'grants.changed';
    public const PROFILE_INFO_CHANGED = 'profile.info.changed';
    public const PROFILE_PHOTO_CHANGED = 'profile.photo.changed';
    public const PROFILE_INFO_LABELS = [
        'perusahaan' => 'Perusahaan', 'whatsapp' => 'WhatsApp', 'telegram' => 'ID Telegram', 'alamat' => 'Alamat',
    ];
    public const TABLE = 'log_user';
    private bool $ready = false;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function enabled(): bool
    {
        $config = config('CrbAkses');
        if ($config === null || ! property_exists($config, 'userAuditEnabled')) {
            return false;
        }
        $enabled = get_object_vars($config)['userAuditEnabled'] ?? null;
        if (! is_bool($enabled) || ($enabled && ($config->accessVersion ?? null) !== 2)) {
            throw new RuntimeException('Invalid user audit configuration.');
        }

        return $enabled;
    }

    /** Unsupported account writers are allowed only in explicit/compatible opt-out. */
    public static function allowsUncoveredWriter(): bool
    {
        try {
            return ! AuthEpoch::enabled() && ! self::enabled();
        } catch (RuntimeException) {
            return false;
        }
    }

    public static function allowsAuditedProfileInfo(): bool
    {
        try {
            return ! AuthEpoch::enabled() && self::enabled();
        } catch (RuntimeException) {
            return false;
        }
    }

    public static function allowsAuditedProfilePhoto(): bool
    {
        return self::allowsAuditedProfileInfo();
    }

    /** Acquire the metadata lock and verify that a table can participate in rollback. */
    public function assertTransactionalTable(string $table, array $columns): void
    {
        $this->assertTransaction();
        if (! $this->db->table($table)->select($columns)->where('1 = 0', null, false)->get()) {
            throw new RuntimeException('Profile writer table unavailable.');
        }
        $info = $this->db->query('SELECT ENGINE FROM information_schema.TABLES'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$this->db->prefixTable($table)]);
        if ($info === false || strtolower($info->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
            throw new RuntimeException('Profile writer requires InnoDB.');
        }
    }

    public function appendOwnProfileInfoChange(User $actor, array $fields): void
    {
        $this->assertTransaction();
        $labels = array_intersect_key(self::PROFILE_INFO_LABELS, array_flip($fields));
        if (! self::allowsAuditedProfileInfo() || ! self::validUserId($actor->id)
            || $labels === [] || count($labels) !== count($fields)) {
            throw new InvalidArgumentException('Invalid profile info audit event.');
        }
        $this->appendOwnProfileChange($actor, self::PROFILE_INFO_CHANGED, implode(', ', $labels));
    }

    public function appendOwnProfilePhotoChange(User $actor): void
    {
        if (! self::allowsAuditedProfilePhoto() || ! self::validUserId($actor->id)) {
            throw new InvalidArgumentException('Invalid profile photo audit event.');
        }
        $this->appendOwnProfileChange($actor, self::PROFILE_PHOTO_CHANGED, 'Ganti foto profil');
    }

    private function appendOwnProfileChange(User $actor, string $action, string $label): void
    {
        $table = 'log_profil';
        $this->assertTransactionalTable($table, ['id', 'user_id', 'username', 'ubah_userid', 'ubah_username', 'aksi', 'keterangan', 'created_at']);
        if (! $this->db->table($table)->insert([
            'user_id' => $actor->id, 'username' => $actor->username,
            'ubah_userid' => $actor->id, 'ubah_username' => $actor->username,
            'aksi' => $action, 'keterangan' => $label,
            'created_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
        ])) {
            throw new RuntimeException('Profile audit append failed.');
        }
    }

    /** Hold metadata lock until commit; reject missing/incompatible storage before the mutation. */
    public function assertReady(string $usersTable): void
    {
        $this->ready = false;
        $this->assertTransaction();
        $columns = [
            'id' => ['bigint', true, false], 'user_id' => ['int', true, false],
            'username' => ['varchar', false, true, 30], 'aksi' => ['varchar', false, false, 48],
            'keterangan' => ['varchar', false, true, 500], 'sebelum' => ['json', false, true],
            'sesudah' => ['json', false, true], 'versi' => ['smallint', true, false],
            'ubah_userid' => ['int', true, true], 'ubah_username' => ['varchar', false, true, 30],
            'created_at' => ['datetime', false, false],
        ];
        $table = $this->db->prefixTable(self::TABLE);
        if (! $this->db->table(self::TABLE)->select(array_keys($columns))->where('1 = 0', null, false)->get()) {
            throw new RuntimeException('User audit schema unavailable.');
        }
        $schema = $this->db->query(
            'SELECT c.*, t.ENGINE FROM information_schema.COLUMNS c JOIN information_schema.TABLES t'
            . ' USING (TABLE_SCHEMA, TABLE_NAME) WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ?',
            [$table],
        );
        $actual = array_column($schema->getResultArray(), null, 'COLUMN_NAME');
        $maria = stripos($this->db->getVersion(), 'MariaDB') !== false;
        $checks = $maria ? array_column($this->db->query(
            'SELECT CONSTRAINT_NAME, CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS'
            . ' WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table],
        )->getResultArray(), 'CHECK_CLAUSE', 'CONSTRAINT_NAME') : [];
        if (count($actual) !== count($columns)) {
            throw new RuntimeException('Incompatible user audit column count.');
        }
        foreach ($columns as $name => [$type, $unsigned, $nullable]) {
            $field = $actual[$name] ?? [];
            $matchesType = ($field['DATA_TYPE'] ?? '') === $type
                || ($type === 'json' && ($field['DATA_TYPE'] ?? '') === 'longtext' && $maria
                    && str_replace('`', '', strtolower($checks[$name] ?? '')) === "json_valid({$name})");
            if (! $matchesType || strcasecmp($field['ENGINE'] ?? '', 'InnoDB') !== 0
                || str_contains($field['COLUMN_TYPE'], 'unsigned') !== $unsigned
                || ($field['IS_NULLABLE'] === 'YES') !== $nullable
                || ($type === 'datetime' && (int) $field['DATETIME_PRECISION'] !== 6)
                || ($type === 'varchar' && (int) $field['CHARACTER_MAXIMUM_LENGTH'] !== $columns[$name][3])
                || ($name === 'id' && ($field['COLUMN_KEY'] !== 'PRI' || $field['EXTRA'] !== 'auto_increment'))) {
                throw new RuntimeException('Incompatible user audit schema.');
            }
        }
        $userId = $this->db->query(
            "SELECT DATA_TYPE, COLUMN_TYPE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'id'",
            [$this->db->prefixTable($usersTable)],
        )->getRowArray();
        if (($userId['DATA_TYPE'] ?? null) !== 'int' || $userId['COLUMN_KEY'] !== 'PRI' || ! str_contains($userId['COLUMN_TYPE'], 'unsigned')) {
            throw new RuntimeException('Unsupported Shield user ID schema.');
        }
        $keys = $this->db->query('SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table])->getResultArray();
        $indexes = [];
        foreach ($keys as $key) {
            $indexes[$key['INDEX_NAME']][] = $key['COLUMN_NAME'];
        }
        if (($indexes['PRIMARY'] ?? []) !== ['id'] || ($indexes['log_user_target_time'] ?? []) !== ['user_id', 'created_at', 'id']
            || ($indexes['log_user_time'] ?? []) !== ['created_at', 'id']) {
            throw new RuntimeException('Incompatible user audit indexes.');
        }
        $this->ready = true;
    }

    /** C1 accepts only authenticated user actors and persisted group keys. Never pass raw request data. */
    public function appendGroupChange(User $actor, User $target, array $before, array $after, array $registered): void
    {
        $this->append($actor, $target, self::GROUP_CHANGED, self::groupPayload($before, $registered), self::groupPayload($after, $registered));
    }

    public function appendGrantChange(User $actor, User $target, array $oldGroups, array $newGroups, array $oldDirect, array $newDirect): void
    {
        $groups = setting('AuthGroups.groups');
        $permissions = setting('AuthGroups.permissions');
        if ($oldDirect === $newDirect) {
            $this->appendGroupChange($actor, $target, $oldGroups, $newGroups, $groups);
            return;
        }
        $before = ['permissions' => self::identifiers($oldDirect, $permissions)];
        $after = ['permissions' => self::identifiers($newDirect, $permissions)];
        $action = self::PERMISSION_CHANGED;
        if ($oldGroups !== $newGroups) {
            $action = self::GRANTS_CHANGED;
            $before['groups'] = self::identifiers($oldGroups, $groups);
            $after['groups'] = self::identifiers($newGroups, $groups);
        }
        $this->append($actor, $target, $action, self::encode($before), self::encode($after));
    }

    private function append(User $actor, User $target, string $action, string $before, string $after): void
    {
        $this->assertTransaction();
        if (! $this->ready) {
            throw new RuntimeException('User audit schema was not checked.');
        }
        $this->ready = false;
        if ($before === $after || ! self::validUserId($actor->id) || ! self::validUserId($target->id) || (int) $actor->id === (int) $target->id) {
            throw new InvalidArgumentException('Invalid group audit event.');
        }
        if (! $this->db->table(self::TABLE)->insert([
            'user_id' => $target->id, 'username' => $target->username,
            'ubah_userid' => $actor->id, 'ubah_username' => $actor->username,
            'aksi' => $action, 'versi' => 1,
            'created_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
            'sebelum' => $before, 'sesudah' => $after,
        ])) {
            throw new RuntimeException('User audit append failed.');
        }
    }

    public static function groupPayload(array $groups, array $registered): string
    {
        return self::encode(['groups' => self::identifiers($groups, $registered)]);
    }

    public static function identifiers(array $groups, array $registered): array
    {
        if (! array_is_list($groups) || count($groups) > 64) {
            throw new InvalidArgumentException('Invalid audit group list.');
        }
        foreach ($groups as $key) {
            if (! is_string($key) || ! preg_match('/\A[a-z0-9_-]+(?:\.[a-z0-9_-]+)*\z/', $key)
                || strlen($key) > 64 || ! array_key_exists($key, $registered)) {
                throw new InvalidArgumentException('Invalid audit group identifier.');
            }
        }
        if (count(array_unique($groups)) !== count($groups)) {
            throw new InvalidArgumentException('Duplicate audit group identifier.');
        }
        sort($groups, SORT_STRING);
        return $groups;
    }

    private static function encode(array $payload): string
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        if (strlen($json) > (count($payload) === 1 ? 4096 : 8192)) {
            throw new InvalidArgumentException('Audit payload too large.');
        }

        return $json;
    }

    public static function validUserId(mixed $id): bool
    {
        return (is_int($id) || is_string($id)) && filter_var($id, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) !== false;
    }

    private function assertTransaction(): void
    {
        if ($this->db !== db_connect() || $this->db->DBDriver !== 'MySQLi' || $this->db->transDepth !== 1 || ! $this->db->transStatus()) {
            throw new RuntimeException('User audit requires the shared mutation transaction.');
        }
    }
}
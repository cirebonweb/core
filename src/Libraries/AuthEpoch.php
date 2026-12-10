<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Config\Auth as ShieldAuth;
use CodeIgniter\Session\Handlers\DatabaseHandler;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use Composer\InstalledVersions;
use RuntimeException;

final class AuthEpoch
{
    /** The experimental fence is unavailable in this distribution. */
    public static function enabled(): bool
    {
        return match (env('crb.authEpoch', 'off')) {
            'off' => false,
            'on' => throw new RuntimeException('CORE auth epoch is not available in this release.'),
            default => throw new RuntimeException('Invalid CORE auth epoch mode.'),
        };
    }

    public static function connection(UserModel $provider): BaseConnection
    {
        $db = db_connect();
        $auth = config('Auth');
        $session = config('Session');
        $dbConfig = config('Database');
        $identity = model(UserIdentityModel::class);
        $sessionSettings = setting('Auth.sessionConfig');
        $actions = setting('Auth.actions');
        if (! in_array([InstalledVersions::getVersion('codeigniter4/shield'), InstalledVersions::getVersion('codeigniter4/settings')],
            [['1.4.0.0', '2.2.0.0'], ['1.5.0.0', '2.4.0.0']], true)
            || InstalledVersions::getVersion('codeigniter4/framework') !== '4.7.6.0'
            || config('CrbAkses')->accessVersion !== 2
            || $db->DBDriver !== 'MySQLi' || $dbConfig->defaultGroup !== 'default'
            || $session->driver !== DatabaseHandler::class || $session->DBGroup !== 'default'
            || ! in_array($auth->DBGroup, [null, 'default'], true)
            || $auth->defaultAuthenticator !== 'session' || $auth->authenticators !== ['session' => EpochSession::class]
            || $auth->authenticationChain !== ['session']
            || setting('Auth.allowMagicLinkLogins') !== false || setting('Auth.allowRegistration') !== false
            || ! is_array($sessionSettings) || $sessionSettings !== $auth->sessionConfig
            || ($sessionSettings['allowRemembering'] ?? null) !== false
            || ! is_string($sessionSettings['field'] ?? null) || $sessionSettings['field'] === ''
            || ! is_array($actions) || array_filter($actions, static fn ($action) => $action !== null && $action !== '') !== []
            || $provider::class !== UserModel::class || $provider->db !== $db || $provider->table !== $auth->tables['users']
            || $identity::class !== UserIdentityModel::class || $identity->db !== $db || $identity->table !== $auth->tables['identities']) {
            throw new RuntimeException('Unsupported CORE auth epoch configuration.');
        }

        return $db;
    }

    public static function assertFactory(): void
    {
        $auth = auth();
        if ($auth::class !== \CodeIgniter\Shield\Auth::class || ! (($authenticator = $auth->getAuthenticator()) instanceof EpochSession)) {
            throw new RuntimeException('CORE auth epoch requires the native Shield factory with EpochSession.');
        }
        $authenticator->assertNativeModels($auth->getProvider());
    }

    /** Configure the actual Shield factory, not just a particular route filter. */
    public static function configure(ShieldAuth $auth): void
    {
        if (self::enabled()) {
            $auth->authenticators = ['session' => EpochSession::class];
            $auth->authenticationChain = ['session'];
            $auth->sessionConfig['allowRemembering'] = false;
            $auth->allowRegistration = false;
            $auth->allowMagicLinkLogins = false;
        }
    }

    public static function assertTransactional(BaseConnection $db): void
    {
        $auth = config('Auth');
        // Acquire metadata locks before inspecting metadata; an active transaction
        // holds them through the native credential read and password rehash.
        $users = self::table($db, $auth->tables['users']);
        $epochs = self::table($db, 'user_auth_epoch');
        $identity = self::table($db, $auth->tables['identities']);
        if (! $db->query("SELECT u.id,e.user_id,e.epoch FROM {$users} u JOIN {$epochs} e ON e.user_id=u.id WHERE 1=0")
            || ! $db->query("SELECT id FROM {$identity} WHERE 1=0")) {
            throw new RuntimeException('CORE auth epoch storage unavailable.');
        }
        foreach ([$auth->tables['users'], $auth->tables['identities'], 'user_auth_epoch', config('Session')->savePath] as $table) {
            $query = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$db->prefixTable($table)]);
            if ($query === false || strtolower($query->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
                throw new RuntimeException('CORE auth epoch requires InnoDB on the primary connection.');
            }
        }

        $columns = $db->query('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND (TABLE_NAME=? OR (TABLE_NAME=? AND COLUMN_NAME=\'id\'))',
            [$db->prefixTable('user_auth_epoch'), $db->prefixTable($auth->tables['users'])]);
        $types = [];
        foreach ($columns === false ? [] : $columns->getResultArray() as $column) {
            $types[$column['TABLE_NAME']][$column['COLUMN_NAME']] = [$column['COLUMN_TYPE'], $column['IS_NULLABLE']];
        }
        $actual = $types[$db->prefixTable('user_auth_epoch')] ?? [];
        $integer = static fn ($pair, string $type): bool => ($pair[1] ?? null) === 'NO'
            && preg_match('/\A' . $type . '(?:\([0-9]+\))? unsigned\z/', $pair[0] ?? '') === 1;
        $keys = $db->query("SHOW INDEX FROM {$epochs} WHERE Key_name='PRIMARY'");
        $key = $keys === false ? [] : $keys->getResultArray();
        $keys = $db->query("SHOW INDEX FROM {$users} WHERE Key_name='PRIMARY'");
        $userKey = $keys === false ? [] : $keys->getResultArray();
        $ddl = $db->query("SHOW CREATE TABLE {$epochs}");
        $create = $ddl === false ? '' : ($ddl->getRowArray()['Create Table'] ?? '');
        if (count($actual) !== 2 || ! $integer($actual['user_id'] ?? [], 'int') || ! $integer($actual['epoch'] ?? [], 'bigint')
            || ! $integer($types[$db->prefixTable($auth->tables['users'])]['id'] ?? [], 'int')
            || count($userKey) !== 1 || $userKey[0]['Column_name'] !== 'id'
            || count($key) !== 1 || $key[0]['Column_name'] !== 'user_id'
            || ! preg_match('/\bCHECK\s*\(\s*\(*\s*`?epoch`?\s*>\s*0\s*\)/i', $create)
            || preg_match('/\bNOT\s+ENFORCED\b/i', $create)) {
            throw new RuntimeException('Incompatible CORE authentication fence schema.');
        }
    }

    public static function table(BaseConnection $db, string $table): string
    {
        $name = $db->prefixTable($table);
        if (! preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
            throw new RuntimeException('Invalid CORE auth epoch table name.');
        }

        return '`' . $name . '`';
    }

    public static function valid(mixed $epoch): bool
    {
        // Reserve the maximum value: a saturated fence is never usable.
        return is_string($epoch) && preg_match('/\A[1-9][0-9]{0,19}\z/', $epoch) === 1
            && (strlen($epoch) < 20 || strcmp($epoch, '18446744073709551615') < 0);
    }

    public static function read(BaseConnection $db, int $id, bool $lock = false): ?string
    {
        $users = self::table($db, config('Auth')->tables['users']);
        $epochs = self::table($db, 'user_auth_epoch');
        $sql = "SELECT CAST(e.epoch AS CHAR) AS epoch FROM {$users} u JOIN {$epochs} e ON e.user_id = u.id
                WHERE u.id = ? AND u.active = 1 AND u.deleted_at IS NULL";
        $row = $db->query($sql . ($lock ? ' FOR UPDATE' : ''), [$id]);
        if ($row === false) {
            throw new RuntimeException('CORE auth epoch read failed.');
        }
        $epoch = $row->getNumRows() === 1 ? ($row->getRowArray()['epoch'] ?? null) : null;

        return self::valid($epoch) ? $epoch : null;
    }
}
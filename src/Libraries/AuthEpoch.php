<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Config\Auth as ShieldAuth;
use CodeIgniter\Session\Handlers\DatabaseHandler;
use CodeIgniter\Shield\Models\UserModel;
use Composer\InstalledVersions;
use RuntimeException;

final class AuthEpoch
{
    /** Exact opt-in; malformed values never mean legacy mode. */
    public static function enabled(): bool
    {
        return match (env('crb.authEpoch', 'off')) {
            'off' => false,
            'on' => true,
            default => throw new RuntimeException('Invalid CORE auth epoch mode.'),
        };
    }

    public static function connection(UserModel $provider): BaseConnection
    {
        $db = db_connect();
        $auth = config('Auth');
        $session = config('Session');
        $dbConfig = config('Database');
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
            || (setting('Auth.sessionConfig')['allowRemembering'] ?? null) !== false
            || array_filter(setting('Auth.actions'), static fn ($action) => $action !== null && $action !== '') !== []
            || $provider::class !== UserModel::class || $provider->db !== $db || $provider->table !== $auth->tables['users']) {
            throw new RuntimeException('Unsupported CORE auth epoch configuration.');
        }

        return $db;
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
        foreach ([$auth->tables['users'], $auth->tables['identities'], 'user_auth_epoch', config('Session')->savePath] as $table) {
            $query = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$db->prefixTable($table)]);
            if ($query === false || strtolower($query->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
                throw new RuntimeException('CORE auth epoch requires InnoDB on the primary connection.');
            }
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
        $epoch = $row->getRowArray()['epoch'] ?? null;

        return self::valid($epoch) ? $epoch : null;
    }
}
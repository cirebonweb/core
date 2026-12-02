<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\GroupModel;
use CodeIgniter\Shield\Models\PermissionModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use RuntimeException;

/** Owns the transaction. Callers must not run unrelated writes in its callback. */
final class UserGrantTransaction
{
    public function run(int $actorId, int $targetId, callable $command): int
    {
        if ($actorId === $targetId || ! UserAudit::validUserId($actorId) || ! UserAudit::validUserId($targetId)) {
            return 403;
        }
        $db = db_connect();
        if ($db->DBDriver !== 'MySQLi' || $db->transDepth !== 0 || ! $db->transStatus() || ! $db->transBegin()) {
            throw new RuntimeException('A new shared MySQLi transaction is required.');
        }
        $committed = false;
        try {
            $tables = config('Auth')->tables;
            $provider = auth()->getProvider();
            foreach (['users' => [$provider, UserModel::class], 'groups_users' => [model(GroupModel::class), GroupModel::class],
                'permissions_users' => [model(PermissionModel::class), PermissionModel::class],
                'identities' => [model(UserIdentityModel::class), UserIdentityModel::class]] as $key => [$model, $class]) {
                if ($model::class !== $class || $model->db !== $db || $model->table !== $tables[$key]
                    || ! preg_match('/\A[A-Za-z0-9_]+\z/', $db->prefixTable($tables[$key]))) {
                    throw new RuntimeException('Unsupported Shield model, connection or table.');
                }
            }
            $users = $db->protectIdentifiers($tables['users'], true);
            $ids = [$actorId, $targetId];
            sort($ids, SORT_NUMERIC);
            foreach ($ids as $id) {
                $row = $db->query("SELECT id FROM {$users} WHERE id = ? FOR UPDATE", [$id]);
                if ($row === false) {
                    throw new RuntimeException('User lock failed.', (int) ($db->error()['code'] ?? 0));
                }
                if ($row->getNumRows() !== 1) {
                    return 403;
                }
            }
            // Account locks are already held. Do not acquire a SID lock here:
            // an HTTP caller must already have passed its session guard.
            if (AuthEpoch::enabled() && ! is_cli()) {
                $session = auth()->getAuthenticator();
                if (! $session instanceof EpochSession || session_status() !== PHP_SESSION_ACTIVE
                    || ! $session->matches($actorId, true)) {
                    return 403;
                }
            }
            foreach (['users', 'groups_users', 'permissions_users', 'identities'] as $key) {
                if (! $db->table($tables[$key])->select('id')->where('1 = 0', null, false)->get()) {
                    throw new RuntimeException('Shield table unavailable.');
                }
                $info = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    [$db->prefixTable($tables[$key])]);
                if ($info === false || strtolower($info->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
                    throw new RuntimeException('Transactional Shield tables required.');
                }
            }
            $actor = $provider->findById($actorId);
            $target = $provider->findById($targetId);
            if (! self::eligible($actor) || ! self::eligible($target) || ! $actor->can('users.edit')
                || self::level($actor) < CrbAksesResolver::KELOLA) {
                return 403;
            }
            $status = $command($db, $tables, $actor, $target);
            if ($status === 200) {
                if (! $db->transStatus() || ! $db->transCommit()) {
                    throw new RuntimeException('Grant commit failed.');
                }
                $committed = true;
            }

            return $status;
        } finally {
            if (! $committed && $db->transDepth === 1) {
                $db->transRollback();
            }
        }
    }

    public static function level(User $user): int
    {
        return (new CrbAksesResolver())->resolve(get_object_vars(config('CrbAkses')), 'vendor.user-list',
            static fn () => setting('AuthGroups.groups'), static fn () => $user->inGroup(...));
    }

    public static function eligible(mixed $user): bool
    {
        return $user instanceof User && $user::class === User::class && $user->active === true
            && ! $user->isBanned() && $user->isActivated();
    }
}
<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use Cirebonweb\Models\UserProfilModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\GroupModel;
use CodeIgniter\Shield\Models\PermissionModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use DomainException;
use RuntimeException;

/** V2 account lifecycle for explicitly delegated ordinary accounts. */
final class UserAccountAdministration
{
    public static function enabled(): bool
    {
        return crb_access_version() === 2
            && (config('CrbAkses')->userAccountAdministration ?? false) === true
            && UserAudit::allowsUncoveredWriter();
    }

    public function options(?User $actor, string $permission): array
    {
        if (! self::enabled() || ! UserGrantTransaction::eligible($actor)
            || ! in_array($permission, ['users.create', 'users.edit'], true)
            || ! $actor->can($permission)
            || UserGrantTransaction::level($actor) < CrbAksesResolver::KELOLA) {
            return [];
        }

        return (new UserGroupDelegation())->options($actor);
    }

    public function targetAllowed(?User $actor, ?User $target, bool $includeDisabled = false): bool
    {
        $options = $this->options($actor, 'users.edit');
        return $options !== [] && $target !== null && $target::class === User::class
            && (int) $actor->id !== (int) $target->id
            && (UserGrantTransaction::eligible($target)
                || ($includeDisabled && $target->active === false && $target->isBanned()))
            && $target->getPermissions() === []
            && (new UserGroupDelegation())->groupList($target->getGroups(), $options);
    }

    /** Require native Shield models and one transactional database for all writes. */
    private function storage($db, bool $profile = false): UserModel
    {
        $tables = config('Auth')->tables;
        $provider = auth()->getProvider();
        $models = [
            'users' => [$provider, UserModel::class],
            'groups_users' => [model(GroupModel::class), GroupModel::class],
            'permissions_users' => [model(PermissionModel::class), PermissionModel::class],
            'identities' => [model(UserIdentityModel::class), UserIdentityModel::class],
        ];
        $physical = [];
        foreach ($models as $key => [$instance, $class]) {
            if ($instance::class !== $class || $instance->db !== $db || $instance->table !== $tables[$key]) {
                throw new RuntimeException('Unsupported account model or connection.');
            }
            $physical[] = $tables[$key];
        }
        if ($profile) {
            $physical[] = 'user_profil';
        }
        foreach ($physical as $table) {
            $name = $db->prefixTable($table);
            if (! preg_match('/\A[A-Za-z0-9_]+\z/', $name)) {
                throw new RuntimeException('Unsupported account table.');
            }
            $info = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$name]);
            if ($info === false || strtolower($info->getRowArray()['ENGINE'] ?? '') !== 'innodb') {
                throw new RuntimeException('Transactional account tables required.');
            }
        }

        return $provider;
    }

    /** Creation never applies the legacy default group implicitly. */
    public function create(int $actorId, array $data, array $groups): int
    {
        if (! self::enabled() || ! UserAudit::validUserId($actorId)) {
            throw new DomainException('Forbidden');
        }
        $db = db_connect();
        if ($db->DBDriver !== 'MySQLi' || $db->transDepth !== 0 || ! $db->transStatus() || ! $db->transBegin()) {
            throw new RuntimeException('A shared MySQLi transaction is required.');
        }
        try {
            $users = $this->storage($db, true);
            $table = $db->protectIdentifiers($users->table, true);
            $row = $db->query("SELECT id FROM {$table} WHERE id = ? FOR UPDATE", [$actorId]);
            if ($row === false || $row->getNumRows() !== 1) {
                throw new DomainException('Forbidden');
            }
            $actor = $users->findById($actorId);
            if (! (new UserGroupDelegation())->groupList($groups, $this->options($actor, 'users.create'))) {
                throw new DomainException('Forbidden');
            }
            if (! $users->save(new User([
                'username' => $data['username'], 'email' => $data['email'],
                'password' => $data['password'], 'active' => true,
            ]))) {
                throw new RuntimeException('Account insert failed.');
            }
            $id = (int) $users->getInsertID();
            $target = $users->findById($id);
            if ($target === null || $id < 1) {
                throw new RuntimeException('Account insert not found.');
            }
            $target->syncGroups(...$groups);
            $profiles = new UserProfilModel($db);
            if (! $profiles->insert(['user_id' => $id])) {
                throw new RuntimeException('Account profile insert failed.');
            }
            $stored = $users->findById($id);
            $actual = $stored?->getGroups() ?? [];
            sort($actual, SORT_STRING);
            sort($groups, SORT_STRING);
            if (! UserGrantTransaction::eligible($stored) || $actual !== $groups || $stored->getPermissions() !== []
                || $stored->username !== $data['username'] || $stored->email !== $data['email']
                || ! service('passwords')->verify($data['password'], $stored->getPasswordHash() ?? '')
                || ! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Account insert not verified.');
            }

            return $id;
        } finally {
            if ($db->transDepth === 1) {
                $db->transRollback();
            }
        }
    }

    /** Change credentials or status and revoke sessions in the same transaction. */
    public function change(int $actorId, int $targetId, array $data, ?bool $active = null): void
    {
        if (! self::enabled() || ! UserAudit::validUserId($actorId)
            || ! UserAudit::validUserId($targetId) || $actorId === $targetId) {
            throw new DomainException('Forbidden');
        }

        (new AuthSesiLibrari())->logoutGlobalForAccountAdministration($actorId, $targetId, function (User $target) use ($actorId, $targetId, $data, $active): bool {
            $users = $this->storage(db_connect());
            $actor = $users->findById($actorId);
            if (! $this->targetAllowed($actor, $target, $active !== null)) {
                throw new DomainException('Forbidden');
            }
            // Refuse accounts with additional identity types (e.g. access tokens).
            // Their credential/revocation lifecycle is outside this command.
            $identities = db_connect()->table(config('Auth')->tables['identities'])
                ->select('type')->where('user_id', $targetId)->get();
            if ($identities === false || array_column($identities->getResultArray(), 'type') !== ['email_password']) {
                throw new DomainException('Forbidden');
            }
            if ($active === null) {
                $target->fill(array_intersect_key($data, array_flip(['username', 'email', 'password'])));
                // Shield handles identity-only updates even when attributes are unchanged.
                if (! $users->save($target)) {
                    return false;
                }
            } elseif (! $users->update($targetId, ['status' => $active ? null : 'banned', 'active' => $active])) {
                return false;
            }

            $saved = $users->findById($targetId);
            $beforeGroups = $target->getGroups();
            $afterGroups = $saved?->getGroups() ?? [];
            sort($beforeGroups, SORT_STRING);
            sort($afterGroups, SORT_STRING);
            if ($saved === null || $afterGroups !== $beforeGroups || $saved->getPermissions() !== []) {
                return false;
            }
            if ($active !== null) {
                return $saved->active === $active && ($active ? ! $saved->isBanned() : $saved->isBanned());
            }
            return $saved->username === $data['username'] && $saved->email === $data['email']
                && (! isset($data['password']) || service('passwords')->verify($data['password'], $saved->getPasswordHash() ?? ''));
        });
    }
}

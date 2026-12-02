<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use CodeIgniter\Shield\Entities\User;
use InvalidArgumentException;

/** Internal command only; the actor ID must come from a trusted authenticated context. */
final class UserGrantAdministration
{
    public static function snapshot(int $id, array $groups, array $direct): string
    {
        sort($groups, SORT_STRING);
        sort($direct, SORT_STRING);

        return hash('sha256', json_encode([$id, $groups, $direct], JSON_THROW_ON_ERROR));
    }

    public function replace(int $actorId, int $targetId, array $input): int
    {
        if (array_diff(array_keys($input), ['groups', 'permissions', 'review', 'state']) !== []
            || ! is_array($input['groups'] ?? null) || ! is_array($input['permissions'] ?? null)
            || ! is_string($input['state'] ?? null) || ! preg_match('/\A[0-9a-f]{64}\z/', $input['state'])
            || ! is_bool($input['review'] ?? null)) {
            return 400;
        }
        if (! UserAudit::enabled()) {
            return 403;
        }

        return (new UserGrantTransaction())->run($actorId, $targetId, function ($db, $tables, User $actor, User $target) use ($input, $targetId): int {
            $groups = setting('AuthGroups.groups');
            $permissions = setting('AuthGroups.permissions');
            $matrix = setting('AuthGroups.matrix');
            $config = config('CrbAkses');
            $policy = $config->userGrantAdministration ?? [];
            if (! is_array($groups) || ! is_array($permissions) || ! is_array($matrix) || ! is_array($policy)
                || ! is_array($policy['byActorGroup'] ?? null) || ! is_callable($policy['approve'] ?? null)) {
                return 403;
            }
            try {
                $old = ['groups' => UserAudit::identifiers($target->getGroups(), $groups),
                    'permissions' => UserAudit::identifiers($target->getPermissions(), $permissions)];
                $new = ['groups' => UserAudit::identifiers($input['groups'], $groups),
                    'permissions' => UserAudit::identifiers($input['permissions'], $permissions)];
                $protected = UserAudit::identifiers($config->userGroupDelegation['protected'] ?? [], $groups);
            } catch (InvalidArgumentException) {
                return 403;
            }
            if ($protected === [] || $new['groups'] === [] || $old['groups'] === []
                || ! $this->safe($old, $protected, $policy, $matrix, $permissions)
                || ! $this->safe($new, $protected, $policy, $matrix, $permissions)
                || $target->can('users.edit', 'users.create', 'users.delete', 'users.manage-admins', 'admin.access', 'admin.settings')) {
                return 403;
            }
            $transfer = $old['groups'] !== $new['groups'];
            if (($transfer && ($old['permissions'] !== [] || $new['permissions'] !== []) && ! $input['review'])
                || ! $this->authorized($actor, $targetId, $old, $new, $policy, $matrix, $transfer)) {
                return 403;
            }
            if (! hash_equals(self::snapshot($targetId, $old['groups'], $old['permissions']), $input['state'])) {
                return 409;
            }
            $audit = new UserAudit($db);
            $audit->assertReady($tables['users']);
            if ($old === $new) {
                return 200;
            }
            if ($transfer) {
                $target->syncGroups(...$new['groups']);
            }
            if ($old['permissions'] !== $new['permissions']) {
                $target->syncPermissions(...$new['permissions']);
            }
            foreach (['groups' => ['groups_users', 'group'], 'permissions' => ['permissions_users', 'permission']] as $kind => [$table, $column]) {
                $result = $db->table($tables[$table])->select($column)->where('user_id', $targetId)->get();
                $stored = $result === false ? null : array_column($result->getResultArray(), $column);
                if (! $db->transStatus() || $stored === null || UserAudit::identifiers($stored, $kind === 'groups' ? $groups : $permissions) !== $new[$kind]) {
                    throw new \RuntimeException('Persisted grant state does not match command.');
                }
            }
            $audit->appendGrantChange($actor, $target, $old['groups'], $new['groups'], $old['permissions'], $new['permissions']);

            return 200;
        });
    }

    private function safe(array $state, array $protected, array $policy, array $matrix, array $permissions): bool
    {
        $grants = $state['permissions'];
        foreach ($state['groups'] as $group) {
            if (in_array($group, $protected, true) || array_key_exists($group, $policy['byActorGroup'])) {
                return false;
            }
            try {
                $grants = [...$grants, ...UserAudit::identifiers($matrix[$group] ?? [], $permissions)];
            } catch (InvalidArgumentException|\TypeError) {
                return false;
            }
        }
        foreach ($grants as $grant) {
            if (str_starts_with($grant, 'users.') || str_starts_with($grant, 'admin.')) {
                return false;
            }
        }

        return true;
    }

    private function authorized(User $actor, int $targetId, array $old, array $new, array $policy, array $matrix, bool $transfer): bool
    {
        $groups = setting('AuthGroups.groups');
        $permissions = setting('AuthGroups.permissions');
        foreach ($policy['byActorGroup'] as $actorGroup => $rule) {
            if (! is_string($actorGroup) || ! $actor->inGroup($actorGroup) || ! is_array($rule)
                || ! is_array($rule['groups'] ?? null) || ! is_array($rule['permissions'] ?? null)) {
                continue;
            }
            try {
                $scopeGroups = UserAudit::identifiers($rule['groups'], $groups);
                $scopePermissions = UserAudit::identifiers($rule['permissions'], $permissions);
            } catch (InvalidArgumentException) {
                continue;
            }
            if (array_diff([...$old['groups'], ...$new['groups']], $scopeGroups) !== []
                || array_diff([...$old['permissions'], ...$new['permissions']], $scopePermissions) !== []) {
                continue;
            }
            $delta = [...array_diff($new['permissions'], $old['permissions']), ...array_diff($old['permissions'], $new['permissions'])];
            foreach ([...array_diff($new['groups'], $old['groups']), ...array_diff($old['groups'], $new['groups'])] as $group) {
                $delta = [...$delta, ...($matrix[$group] ?? [])];
            }
            foreach ($delta as $permission) {
                if (! $actor->can($permission)) {
                    continue 2;
                }
            }
            // Pure APP domain policy: classify group contributions (including outside Shield),
            // target scope and both compositions, and explicitly approve the transfer review.
            if (($policy['approve'])($actorGroup, (int) $actor->id, $targetId, $old, $new, $matrix, $transfer) === true) {
                return true;
            }
        }

        return false;
    }
}
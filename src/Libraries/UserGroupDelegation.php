<?php

namespace Cirebonweb\Libraries;

use CodeIgniter\Shield\Entities\User;

/** Conservative v2 contract: only explicitly delegated, permission-free groups. */
final class UserGroupDelegation
{
    public function options(User $actor): array
    {
        $access = config('CrbAkses');
        $policy = $access->userGroupDelegation ?? [];
        $groups = setting('AuthGroups.groups');
        $matrix = setting('AuthGroups.matrix');
        if (! is_array($policy) || ! is_array($groups) || ! is_array($matrix)
            || ! $this->groupList($policy['protected'] ?? null, $groups)
            || ! is_array($policy['byActorGroup'] ?? null)) {
            return [];
        }

        $accessValues = [];
        $grants = [$access->modules ?? [], $access->global ?? []];
        array_walk_recursive($grants, static function ($value) use (&$accessValues): void {
            if (is_string($value)) {
                $accessValues[$value] = true;
            }
        });
        $permitted = [];
        foreach ($policy['byActorGroup'] as $key => $delegated) {
            if (! isset($groups[$key]) || ! $this->groupList($delegated, $groups)) {
                return [];
            }
            foreach ($delegated as $group) {
                if (in_array($group, $policy['protected'], true) || isset($accessValues[$group]) || ($matrix[$group] ?? []) !== []) {
                    return [];
                }
                if ($actor->inGroup($key)) {
                    $permitted[$group] = crb_group_label($group);
                }
            }
        }

        return $permitted;
    }

    public function targetAllowed(User $actor, User $target, array $options): bool
    {
        return $options !== [] && (int) $actor->id !== (int) $target->id
            && $target->active === true && ! $target->isBanned() && $target->isActivated()
            && $target->getPermissions() === []
            && $this->groupList($target->getGroups(), $options);
    }

    public function groupList(mixed $list, array $registered): bool
    {
        if (! is_array($list) || ! array_is_list($list) || $list === []) {
            return false;
        }
        foreach ($list as $group) {
            if (! is_string($group) || ! array_key_exists($group, $registered)) {
                return false;
            }
        }

        return count(array_unique($list)) === count($list);
    }
}
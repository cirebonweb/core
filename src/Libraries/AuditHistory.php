<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

/** Read gates only. The APP must opt in and decide its own target scope. */
final class AuditHistory
{
    public const MODULE = 'vendor.log-user';
    public const PERMISSION = 'users.audit.read';

    public static function enabled(string $kind): bool
    {
        try {
            if (crb_access_version() !== 2 || AuthEpoch::enabled()) {
                return false;
            }
            $config = get_object_vars(config('CrbAkses'));

            return match ($kind) {
                'user' => isset($config['modules'][self::MODULE]) && ($config['userHistoryScope'] ?? null) instanceof \Closure,
                'profile' => ($config['ownProfileHistory'] ?? null) === true,
                default => false,
            };
        } catch (\Throwable) {
            return false;
        }
    }

    public static function targets(string $kind): array|string|null
    {
        if (! self::enabled($kind)) {
            return null;
        }
        $actor = crb_access_actor();
        if (! UserAudit::validUserId($actor?->id)) {
            return null;
        }
        if ($kind === 'profile') {
            return aksesModul('profil', 'lihat') ? [(int) $actor->id] : null;
        }
        if (! crb_access_action(self::MODULE, 'lihat', self::PERMISSION)) {
            return null;
        }
        try {
            $resolve = config('CrbAkses')->userHistoryScope;
            $scope = $resolve($actor);
            if ($scope === 'all') {
                return 'all';
            }
            if (! is_array($scope) || ! array_is_list($scope) || $scope === [] || count($scope) > 1000) {
                return null;
            }
            foreach ($scope as $id) {
                if (! UserAudit::validUserId($id)) {
                    return null;
                }
            }
            $ids = array_values(array_unique(array_map('intval', $scope)));
            sort($ids, SORT_NUMERIC);

            return $ids;
        } catch (\Throwable) {
            log_message('warning', 'Audit history scope unavailable.');

            return null;
        }
    }
}
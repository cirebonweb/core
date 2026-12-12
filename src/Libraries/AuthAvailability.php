<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use Cirebonweb\Config\CrbRoutes;
use CodeIgniter\Router\RouteCollection;

/** The APP's Shield policy is a ceiling; the stored switch may only narrow it. */
final class AuthAvailability
{
    public static function permitted(string $feature): bool
    {
        $flag = match ($feature) {
            'authRegistration' => 'allowRegistration',
            'authMagicLink' => 'allowMagicLinkLogins',
            default => null,
        };

        return $flag !== null && UserAudit::allowsUncoveredWriter()
            && (config('Auth')->{$flag} ?? false) === true
            && setting('Auth.' . $flag) === true
            && ($feature !== 'authRegistration' || self::ordinaryDefaultGroup());
    }

    public static function open(string $feature): bool
    {
        return self::permitted($feature) && setting('App.' . $feature) === 'true';
    }

    public static function routes(RouteCollection $routes, CrbRoutes $core): void
    {
        $auth = service('auth');
        if (! UserAudit::allowsUncoveredWriter()) {
            $auth->routes($routes, ['only' => ['login', 'logout']]);
            return;
        }

        $except = ['magic-link'];
        if (! self::open('authRegistration')) {
            $except[] = 'register';
        }
        $auth->routes($routes, ['except' => $except]);
        if (self::open('authMagicLink')) {
            $core->auth()->routes($routes);
        }
    }

    private static function ordinaryDefaultGroup(): bool
    {
        $group = setting('AuthGroups.defaultGroup');
        $groups = setting('AuthGroups.groups');
        $matrix = setting('AuthGroups.matrix');
        $access = config('CrbAkses');
        if (! is_string($group) || $group === '' || ! is_array($groups) || ! isset($groups[$group])
            || ! is_array($matrix) || ($matrix[$group] ?? []) !== []) {
            return false;
        }

        // Do not self-enroll into built-in privileged roles or APP delegation roles.
        $delegation = $access->userGroupDelegation ?? [];
        $grants = $access->userGrantAdministration ?? [];

        $protected = $delegation['protected'] ?? [];
        if (! is_array($protected) || in_array($group, ['superadmin', 'admin', 'developer', 'beta', ...$protected], true)
            || isset($delegation['byActorGroup'][$group]) || isset($grants['byActorGroup'][$group])) {
            return false;
        }

        $managed = $access->global['kelola'] ?? [];
        if (is_array($managed) && in_array($group, $managed, true)) {
            return false;
        }
        foreach ($access->modules ?? [] as $module => $policy) {
            if (str_starts_with($module, 'vendor.') && is_array($policy)) {
                $managed = $policy['kelola'] ?? (array_is_list($policy) ? $policy : []);
                if (is_array($managed) && in_array($group, $managed, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
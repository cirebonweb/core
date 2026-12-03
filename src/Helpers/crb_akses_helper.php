<?php

use Cirebonweb\Libraries\CrbAksesConfigurationException;
use Cirebonweb\Libraries\CrbAksesResolver;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Entities\User;

if (! function_exists('aksesModul')) {
    /**
     * Pemanggilan lama hanya untuk legacy. Pada v2, sebutkan tingkat secara
     * eksplisit agar call site lama (termasuk mutasi) tidak menerima grant v2.
     */
    function aksesModul(string $module, string $level = 'lihat'): bool
    {
        $minimum = match ($level) {
            'lihat' => CrbAksesResolver::LIHAT,
            'kelola' => CrbAksesResolver::KELOLA,
            default => null,
        };
        if ($minimum === null) {
            log_message('error', 'CrbAkses: tingkat akses yang diminta tidak dikenal.');

            return false;
        }

        if (func_num_args() === 1 && crb_access_version() !== 1) {
            log_message('error', 'CrbAkses: call site legacy tidak dapat memakai policy nonlegacy.');

            return false;
        }

        return tingkatAkses($module) >= $minimum;
    }
}

if (! function_exists('crb_access_version')) {
    function crb_access_version(): mixed
    {
        $config = config('CrbAkses');

        return $config !== null && property_exists($config, 'accessVersion')
            ? (get_object_vars($config)['accessVersion'] ?? null)
            : 1;
    }
}

if (! function_exists('crb_access_actor')) {
    /** Authenticated and usable Shield session; does not switch the shared authenticator. */
    function crb_access_actor(): ?User
    {
        $session = auth()->getAuthenticator();
        if (! $session instanceof Session || ! $session->loggedIn()) {
            return null;
        }

        $user = $session->getUser();

        return $user instanceof User && $user->active === true && ! $user->isBanned() && $user->isActivated()
            ? $user
            : null;
    }
}

if (! function_exists('crb_access_action')) {
    /** UI and explicit controller checks; backend route guards remain mandatory. */
    function crb_access_action(string $module, string $level, ?string $permission = null): bool
    {
        if (! in_array($level, ['lihat', 'kelola'], true) || ($permission !== null && trim($permission) === '')) {
            return false;
        }

        $allowed = crb_access_version() === 1 ? aksesModul($module) : aksesModul($module, $level);

        return $allowed
            && ($permission === null || (crb_access_actor()?->can($permission) ?? false));
    }
}

if (! function_exists('tingkatAkses')) {
    /** Periksa tingkat umum; tidak mencakup permission khusus atau aturan domain. */
    function tingkatAkses(string $module): int
    {
        $config = config('CrbAkses');
        $data = $config === null ? [] : get_object_vars($config);
        $version = crb_access_version();
        $resolver = new CrbAksesResolver();

        if ($version === 1) {
            return $resolver->legacy(
                $config->modules ?? null,
                $module,
                static fn (): bool => crb_access_actor() !== null,
                static fn (string ...$groups): bool => crb_access_actor()?->inGroup(...$groups) ?? false
            );
        }

        try {
            if ($version !== 2) {
                throw new CrbAksesConfigurationException('accessVersion tidak valid.');
            }

            foreach (['global', 'globalExcept'] as $option) {
                if (property_exists($config, $option) && ! array_key_exists($option, $data)) {
                    throw new CrbAksesConfigurationException('Opsi global harus publik dan terinisialisasi.');
                }
            }

            return $resolver->resolve(
                $data,
                $module,
                static fn () => setting('AuthGroups.groups'),
                static function (): ?Closure {
                    $user = crb_access_actor();

                    return $user === null ? null : $user->inGroup(...);
                }
            );
        } catch (CrbAksesConfigurationException $error) {
            log_message('error', 'CrbAkses: {diagnostic}', ['diagnostic' => $error->getMessage()]);

            return CrbAksesResolver::TIDAK_AKSES;
        }
    }
}

if (! function_exists('crb_group_label')) {
    /**
     * Label tampil untuk group dari AuthGroups. Fallback ke key bila title tidak tersedia.
     */
    function crb_group_label(string $group): string
    {
        $groups = setting('AuthGroups.groups');
        $title  = is_array($groups) ? ($groups[$group]['title'] ?? null) : null;

        return is_string($title) && trim($title) !== '' ? $title : $group;
    }
}

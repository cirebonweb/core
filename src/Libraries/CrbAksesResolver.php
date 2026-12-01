<?php

declare(strict_types=1);

namespace Cirebonweb\Libraries;

use UnexpectedValueException;

final class CrbAksesResolver
{
    public const TIDAK_AKSES = 0;
    public const LIHAT = 1;
    public const KELOLA = 2;

    private const KEY_PATTERN = '[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*';

    /** Legacy deliberately preserves the original Shield calls and error semantics. */
    public function legacy(mixed $modules, string $module, callable $loggedIn, callable $inGroup): int
    {
        if (! is_array($modules) || ! array_key_exists($module, $modules)) {
            throw new UnexpectedValueException(sprintf(
                'Konfigurasi CrbAkses::$modules harus mendefinisikan modul "%s".',
                $module
            ));
        }

        $groups = $modules[$module];
        if ($groups === 'session') {
            return $loggedIn() ? self::LIHAT : self::TIDAK_AKSES;
        }

        if (! is_array($groups) || ! array_is_list($groups)) {
            throw new UnexpectedValueException(sprintf(
                'Kebijakan akses untuk modul "%s" harus berupa "session" atau daftar group.',
                $module
            ));
        }

        foreach ($groups as $group) {
            if (! is_string($group) || trim($group) === '') {
                throw new UnexpectedValueException(sprintf(
                    'Kebijakan group untuk modul "%s" hanya boleh berisi nama group yang valid.',
                    $module
                ));
            }
        }

        return $groups === [] || $inGroup(...$groups) ? self::LIHAT : self::TIDAK_AKSES;
    }

    /**
     * Evaluate a v2 policy without caching or depending on CI services.
     * $authenticatedMember returns Shield's group matcher only for a valid session.
     * $registeredGroups returns the registered group map (not memberships).
     * Invalid config throws before any grant is evaluated.
     *
     * @param callable(): mixed                 $registeredGroups
     * @param callable(): (callable|null)       $authenticatedMember
     */
    public function resolve(
        array $config,
        string $module,
        callable $registeredGroups,
        callable $authenticatedMember
    ): int {
        $modules = $config['modules'] ?? null;
        if (! self::validKey($module) || ! is_array($modules) || ! array_key_exists($module, $modules)) {
            throw new CrbAksesConfigurationException('Key modul tidak valid atau belum terdaftar.');
        }

        $references = [];
        $selected = null;
        foreach ($modules as $key => $policy) {
            if (! self::validKey($key)) {
                throw new CrbAksesConfigurationException('Key pada modules tidak valid.');
            }

            $normalized = $this->modulePolicy($policy, $references);
            if ($key === $module) {
                $selected = $normalized;
            }
        }

        $global = array_key_exists('global', $config) ? $config['global'] : [];
        $global = $this->grantMap($global, $references, false);
        $except = array_key_exists('globalExcept', $config) ? $config['globalExcept'] : [];
        $excluded = $this->excluded($module, $except);

        if ($references !== []) {
            $groups = $registeredGroups();
            foreach ($references as $group) {
                if (! is_array($groups) || ! array_key_exists($group, $groups)) {
                    throw new CrbAksesConfigurationException('Policy merujuk group Shield yang tidak terdaftar.');
                }
            }
        }

        if ($selected === 'deny') {
            return self::TIDAK_AKSES;
        }

        $public = $selected === 'public' ? self::LIHAT : self::TIDAK_AKSES;
        $member = $authenticatedMember();
        if ($member === null) {
            return $public;
        }

        $local = is_array($selected) ? $this->grantLevel($selected, $member) : self::LIHAT;

        return max($public, $local, $excluded ? self::TIDAK_AKSES : $this->grantLevel($global, $member));
    }

    private function modulePolicy(mixed $policy, array &$references): string|array
    {
        if (in_array($policy, ['public', 'session', 'deny'], true)) {
            return $policy;
        }

        if (! is_array($policy) || $policy === []) {
            throw new CrbAksesConfigurationException('Policy modul v2 harus eksplisit; array kosong tidak valid.');
        }

        if (array_is_list($policy)) {
            $policy = ['kelola' => $policy];
        }

        return $this->grantMap($policy, $references);
    }

    private function grantMap(mixed $grants, array &$references, bool $allowSession = true): array
    {
        if (! is_array($grants)) {
            throw new CrbAksesConfigurationException('Peta grant harus berupa array.');
        }

        foreach ($grants as $level => $grant) {
            if ($level !== 'lihat' && $level !== 'kelola') {
                throw new CrbAksesConfigurationException('Tingkat grant tidak dikenal.');
            }
            if ($allowSession && $level === 'kelola' && $grant === 'session') {
                continue;
            }
            if (! is_array($grant) || ! array_is_list($grant)) {
                throw new CrbAksesConfigurationException('Grant harus berupa daftar group Shield.');
            }
            foreach ($grant as $group) {
                if (! is_string($group) || trim($group) === '' || strtolower(trim($group)) !== $group) {
                    throw new CrbAksesConfigurationException('Nama group pada policy tidak valid.');
                }
                $references[$group] = $group;
            }
        }

        return $grants;
    }

    private function grantLevel(array $policy, callable $member): int
    {
        $manage = $policy['kelola'] ?? [];
        if ($manage === 'session' || ($manage !== [] && $member(...$manage))) {
            return self::KELOLA;
        }

        $view = $policy['lihat'] ?? [];

        return $view !== [] && $member(...$view) ? self::LIHAT : self::TIDAK_AKSES;
    }

    private function excluded(string $module, mixed $patterns): bool
    {
        if (! is_array($patterns) || ! array_is_list($patterns)) {
            throw new CrbAksesConfigurationException('globalExcept harus berupa daftar pola.');
        }

        $excluded = false;
        foreach ($patterns as $pattern) {
            if (! is_string($pattern) || preg_match('/\A' . self::KEY_PATTERN . '(?:\.\*)?\z/', $pattern) !== 1) {
                throw new CrbAksesConfigurationException('Pola globalExcept tidak valid.');
            }
            $excluded = $excluded || $pattern === $module
                || (str_ends_with($pattern, '.*') && str_starts_with($module, substr($pattern, 0, -1)));
        }

        return $excluded;
    }

    private static function validKey(mixed $key): bool
    {
        return is_string($key) && preg_match('/\A' . self::KEY_PATTERN . '\z/', $key) === 1;
    }
}
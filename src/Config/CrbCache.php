<?php

namespace Cirebonweb\Config;

use CodeIgniter\Config\BaseConfig;

class CrbCache extends BaseConfig
{
    use ExplicitConfigEnvironment;

    public const DEFAULTS = [
        'default' => 900,
        'items'   => [
            'cache_device'          => 900,
            'statistik_user_list'   => 3600,
            'statistik_user_login'  => 3600,
            'statistik_log_email'   => 3600,
        ],
    ];

    /** Durasi cache dalam detik; JSON runtime dapat mengungguli nilai ini. */
    public array $cache = self::DEFAULTS;

    public function cacheTtl(string $key): int
    {
        return (int) ($this->cache['items'][$key] ?? $this->cache['default']);
    }

    public static function effective(): array
    {
        $config = config('CrbCache') ?? config(self::class);
        if (get_class($config) !== self::class || $config->hasExplicitEnvironment || $config->cache !== self::DEFAULTS) {
            return $config->cache;
        }

        return (config('Crb') ?? config(Crb::class))->cache;
    }
}
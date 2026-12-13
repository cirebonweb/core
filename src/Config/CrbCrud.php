<?php

namespace Cirebonweb\Config;

use CodeIgniter\Config\BaseConfig;

class CrbCrud extends BaseConfig
{
    use ExplicitConfigEnvironment;

    public const DEFAULTS = [
        'length'       => 25,
        'lengthMenu'   => [10, 25, 50, 100],
        'searchDelay'  => 400,
        'defaultOrder' => null,
    ];

    public array $crud = self::DEFAULTS;

    public static function effective(): array
    {
        $config = config('CrbCrud') ?? config(self::class);
        if (get_class($config) !== self::class || $config->hasExplicitEnvironment || $config->crud !== self::DEFAULTS) {
            return $config->crud;
        }

        return (config('Crb') ?? config(Crb::class))->crud;
    }
}
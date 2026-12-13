<?php

namespace Config;

class CrbCache extends \Cirebonweb\Config\CrbCache
{
    public function __construct()
    {
        $this->cache['default'] = 800;
        parent::__construct();
    }
}
<?php

namespace Config;

class Crb extends \Cirebonweb\Config\Crb
{
    public function __construct()
    {
        $this->cache['default'] = 700;
        $this->crud['length'] = 3;
        parent::__construct();
    }
}
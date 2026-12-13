<?php

namespace Config;

class CrbCrud extends \Cirebonweb\Config\CrbCrud
{
    public function __construct()
    {
        $this->crud['length'] = 2;
        parent::__construct();
    }
}
<?php

namespace Cirebonweb\Config;

/** @deprecated Configure CrbCache and CrbCrud separately in new APPs. */
class Crb extends CrbCache
{
    public array $crud = CrbCrud::DEFAULTS;
}

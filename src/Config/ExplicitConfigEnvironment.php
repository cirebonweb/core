<?php

namespace Cirebonweb\Config;

/** Tracks CI4 environment overrides even when a value equals the shipped default. */
trait ExplicitConfigEnvironment
{
    private bool $hasExplicitEnvironment = false;

    protected function getEnvValue(string $property, string $prefix, string $shortPrefix)
    {
        $value = parent::getEnvValue($property, $prefix, $shortPrefix);
        if ($value !== null && $value !== false) {
            $this->hasExplicitEnvironment = true;
        }

        return $value;
    }
}
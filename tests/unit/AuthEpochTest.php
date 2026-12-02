<?php

declare(strict_types=1);

use Cirebonweb\Libraries\AuthEpoch;
use PHPUnit\Framework\TestCase;

final class AuthEpochTest extends TestCase
{
    public function testCanonicalUnsignedFenceWithoutIntegerConversion(): void
    {
        foreach (['1', '9223372036854775808', '18446744073709551614'] as $value) {
            self::assertTrue(AuthEpoch::valid($value));
        }
        foreach ([null, 1, true, '0', '01', '-1', '+1', '1e2', '1 ', '18446744073709551615', '18446744073709551616'] as $value) {
            self::assertFalse(AuthEpoch::valid($value));
        }
    }
}
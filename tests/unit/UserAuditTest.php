<?php

declare(strict_types=1);

use Cirebonweb\Libraries\UserAudit;
use PHPUnit\Framework\TestCase;

final class UserAuditTest extends TestCase
{
    public function testPayloadContainsOnlyCanonicalIdentifiers(): void
    {
        self::assertSame('{"groups":["a","b"]}', UserAudit::groupPayload(['b', 'a'], ['a' => 'Sensitive label', 'b' => []]));
    }

    /** @dataProvider invalidGroupPayloads */
    public function testInvalidPayloadIsRejected(array $groups): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserAudit::groupPayload($groups, ['a' => [], 'b' => []]);
    }

    public static function invalidGroupPayloads(): array
    {
        return [[['secret' => 'sentinel']], [['a', 'a']], [['unregistered']], [[['a']]], [array_fill(0, 65, 'a')]];
    }
}
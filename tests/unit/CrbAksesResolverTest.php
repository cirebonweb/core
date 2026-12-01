<?php

declare(strict_types=1);

use Cirebonweb\Libraries\CrbAksesConfigurationException;
use Cirebonweb\Libraries\CrbAksesResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CrbAksesResolverTest extends TestCase
{
    private const GROUPS = ['reader' => [], 'editor' => []];

    #[DataProvider('validPolicies')]
    public function testResolvesHighestGrant(string $key, array $config, ?array $memberships, int $expected): void
    {
        $actual = (new CrbAksesResolver())->resolve(
            $config,
            $key,
            static fn () => self::GROUPS,
            static fn () => $memberships === null ? null : static fn (...$g) => array_intersect($memberships, $g) !== []
        );
        self::assertSame($expected, $actual);
    }

    public static function validPolicies(): iterable
    {
        $modules = [
            'pub' => 'public', 'session' => 'session', 'never' => 'deny',
            'vendor.item' => ['editor'], 'vendor' => ['editor'], 'vendors.item' => ['editor'],
            'data' => ['lihat' => ['reader', 'editor'], 'kelola' => ['editor']],
            'explicit' => ['kelola' => 'session'], 'empty' => ['lihat' => [], 'kelola' => []],
        ];
        $base = ['modules' => $modules];
        $view = $base + ['global' => ['lihat' => ['reader']]];
        $manage = $base + ['global' => ['kelola' => ['reader']]];

        yield 'anonymous public' => ['pub', $manage, null, 1];
        yield 'public plus global manage' => ['pub', $manage, ['reader'], 2];
        yield 'anonymous session' => ['session', $manage, null, 0];
        yield 'session without group' => ['session', $base, [], 1];
        yield 'deny absolute' => ['never', $manage, ['reader'], 0];
        yield 'anonymous map' => ['data', $manage, null, 0];
        yield 'no group' => ['data', $manage, [], 0];
        yield 'view only' => ['data', $base, ['reader'], 1];
        yield 'overlap' => ['data', $base, ['reader', 'editor'], 2];
        yield 'reversed memberships' => ['data', $base, ['editor', 'reader'], 2];
        yield 'list means manage' => ['vendor.item', $view, ['editor', 'reader'], 2];
        yield 'global view' => ['empty', $view, ['reader'], 1];
        yield 'global manage wins' => ['data', $manage, ['reader'], 2];
        yield 'empty global' => ['empty', $base + ['global' => []], ['reader'], 0];
        yield 'exact excludes global only' => ['data', $manage + ['globalExcept' => ['data']], ['reader'], 1];
        yield 'exact is not prefix' => ['vendor.item', $manage + ['globalExcept' => ['vendor']], ['reader'], 2];
        yield 'prefix excludes descendant' => ['vendor.item', $manage + ['globalExcept' => ['vendor.*']], ['reader'], 0];
        yield 'prefix leaves local grant' => ['vendor.item', $manage + ['globalExcept' => ['vendor.*']], ['editor'], 2];
        yield 'prefix does not match root' => ['vendor', $manage + ['globalExcept' => ['vendor.*']], ['reader'], 2];
        yield 'prefix is dot bounded' => ['vendors.item', $manage + ['globalExcept' => ['vendor.*']], ['reader'], 2];
        yield 'explicit session manage' => ['explicit', $base, [], 2];
        yield 'anonymous explicit session manage' => ['explicit', $base, null, 0];
    }

    #[DataProvider('invalidPolicies')]
    public function testInvalidPolicyFailsBeforeEvaluatingActor(array $config, string $module = 'demo', mixed $groups = self::GROUPS): void
    {
        $this->expectException(CrbAksesConfigurationException::class);
        (new CrbAksesResolver())->resolve(
            $config,
            $module,
            static fn () => $groups,
            static fn () => self::fail('Actor must not be evaluated for invalid policy.')
        );
    }

    public static function invalidPolicies(): iterable
    {
        $base = ['modules' => ['demo' => 'public']];
        yield 'unknown key' => [$base + ['global' => ['kelola' => ['reader']]], 'missing'];
        yield 'global cannot grant session manage' => [$base + ['global' => ['kelola' => 'session']]];
        yield 'bad module id' => [['modules' => ['bad..id' => 'public']], 'bad..id'];
        yield 'malformed modules' => [['modules' => 'public']];
        yield 'malformed sibling' => [['modules' => ['demo' => 'public', 'sibling' => null]]];
        yield 'ambiguous empty list' => [['modules' => ['demo' => []]]];
        yield 'unknown mode' => [['modules' => ['demo' => 'reader']]];
        yield 'mixed keys' => [['modules' => ['demo' => ['editor', 'lihat' => ['reader']]]]];
        yield 'unknown level' => [['modules' => ['demo' => ['write' => ['editor']]]]];
        yield 'unsupported session grant' => [['modules' => ['demo' => ['lihat' => 'session']]]];
        yield 'nested group' => [['modules' => ['demo' => [['editor']]]]];
        yield 'unregistered local group' => [['modules' => ['demo' => ['ghost', 'editor']]]];
        yield 'unregistered global group on public' => [$base + ['global' => ['lihat' => ['ghost']]]];
        yield 'noncanonical group' => [['modules' => ['demo' => [' Editor ']]]];
        yield 'malformed registry' => [['modules' => ['demo' => ['editor']]], 'demo', null];
        yield 'null global' => [$base + ['global' => null]];
        yield 'global list' => [$base + ['global' => ['editor']]];
        yield 'mixed exceptions' => [$base + ['globalExcept' => ['demo', 'extra' => 'vendor.*']]];
        yield 'invalid wildcard after matching exception' => [$base + ['globalExcept' => ['demo', 'vendor.*.other']]];
        yield 'bare wildcard' => [$base + ['globalExcept' => ['*']]];
    }
}
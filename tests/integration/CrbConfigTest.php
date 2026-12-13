<?php

declare(strict_types=1);

use Cirebonweb\Config\CrbCache;
use Cirebonweb\Config\CrbCrud;
use Cirebonweb\Libraries\CacheLibrari;
use Cirebonweb\Libraries\TabelLibrari;
use CodeIgniter\Config\Factories;
use CodeIgniter\Database\Config as Database;
use CodeIgniter\HTTP\IncomingRequest;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class CrbConfigTest extends TestCase
{
    public function testDefaults(): void
    {
        self::assertSame(900, config('CrbCache')->cacheTtl('unknown'));
        self::assertSame(3600, config('CrbCache')->cacheTtl('statistik_user_login'));
        self::assertSame(900, config('Crb')->cacheTtl('cache_device'));
        self::assertSame(CrbCache::DEFAULTS, CrbCache::effective());
        self::assertSame([25, [10, 25, 50, 100], 400, null], array_values(CrbCrud::effective()));
    }

    public function testLegacyAndNewEnvironmentPrecedence(): void
    {
        $vars = [
            'crb.cache.default' => '715',
            'Cirebonweb\\Config\\Crb_crud_length' => '5',
            'crbcache_cache_default' => '900',
            'Cirebonweb\\Config\\CrbCrud.crud.length' => '25',
        ];
        $previous = [];
        try {
            foreach ($vars as $key => $value) {
                $previous[$key] = $_ENV[$key] ?? null;
            }
            foreach (array_slice($vars, 0, 2, true) as $key => $value) {
                $_ENV[$key] = $value;
            }
            Factories::reset('config');
            self::assertSame(715, CrbCache::effective()['default']);
            self::assertSame(5, CrbCrud::effective()['length']);

            foreach (array_slice($vars, 2, null, true) as $key => $value) {
                $_ENV[$key] = $value;
            }
            Factories::reset('config');
            self::assertSame(900, CrbCache::effective()['default']);
            self::assertSame(25, CrbCrud::effective()['length']);
        } finally {
            foreach ($previous as $key => $value) {
                if ($value === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $value;
                }
            }
            Factories::reset('config');
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testActualAppConfigDiscoveryAndConflict(): void
    {
        require __DIR__ . '/../support/config/Crb.php';
        Factories::reset('config');
        self::assertInstanceOf(\Config\Crb::class, config('Crb'));
        self::assertSame(700, CrbCache::effective()['default']);
        self::assertSame(3, CrbCrud::effective()['length']);

        require __DIR__ . '/../support/config/CrbCache.php';
        Factories::reset('config');
        self::assertInstanceOf(\Config\CrbCache::class, config('CrbCache'));
        self::assertSame(800, CrbCache::effective()['default']);
        self::assertSame(3, CrbCrud::effective()['length']);

        require __DIR__ . '/../support/config/CrbCrud.php';
        Factories::reset('config');
        self::assertInstanceOf(\Config\CrbCrud::class, config('CrbCrud'));
        self::assertSame(2, CrbCrud::effective()['length']);
    }

    public function testTableUsesConfiguredAndRequestedLength(): void
    {
        $key = 'crbcrud.crud.length';
        $previous = $_ENV[$key] ?? null;
        $db = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBDebug' => true], false);
        try {
            $_ENV[$key] = '2';
            Factories::reset('config');
            $db->query('CREATE TABLE sample (id INTEGER)');
            $db->query('INSERT INTO sample VALUES (1), (2), (3), (4)');
            $request = $this->createMock(IncomingRequest::class);
            $request->method('getPost')->willReturnOnConsecutiveCalls([], ['length' => 1]);
            $table = new TabelLibrari($db->table('sample'), $request);
            self::assertCount(2, $table->getResult()['data']);
            self::assertCount(1, $table->getResult()['data']);
        } finally {
            $db->close();
            if ($previous === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $previous;
            }
            Factories::reset('config');
        }
    }

    public function testRuntimeJsonPrecedenceAndFallback(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'crb-config-');
        self::assertNotFalse($file);
        $newCache = static fn () => new class ($file) extends CacheLibrari {
            public function __construct(private string $file) {}

            public function lokasi(): string
            {
                return $this->file;
            }
        };

        try {
            file_put_contents($file, '{"cache_device":55,"default":66}');
            $cache = $newCache();
            self::assertSame(55, $cache->ttl('cache_device'));
            self::assertSame(66, $cache->ttl('default'));
            self::assertSame(3600, $cache->ttl('statistik_user_list'));
            self::assertSame(77, $cache->ttl('unknown', 77));
            file_put_contents($file, '{invalid');
            self::assertSame(900, $newCache()->ttl('cache_device'));
        } finally {
            unlink($file);
        }
    }
}
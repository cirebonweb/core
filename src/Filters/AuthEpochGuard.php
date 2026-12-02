<?php

declare(strict_types=1);

namespace Cirebonweb\Filters;

use Cirebonweb\Libraries\AuthEpoch;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

/** Required before routing/page cache, alongside (not instead of) route authorization. */
final class AuthEpochGuard implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        try {
            if (! AuthEpoch::enabled()) {
                return null;
            }
            $stage = 'routing';
            self::assertRouting();
            $stage = 'factory';
            AuthEpoch::assertFactory();
            $stage = 'configuration';
            $db = AuthEpoch::connection(auth()->getProvider());
            $stage = 'storage';
            AuthEpoch::assertTransactional($db);
            service('response')->noCache();

            return null;
        } catch (Throwable $error) {
            log_message('warning', 'CORE auth epoch: preflight refused at {stage} ({type}, {line}).',
                ['stage' => $stage ?? 'mode', 'type' => $error::class, 'line' => $error->getLine()]);

            return service('response')->setStatusCode(503)->noCache()->setBody('Service unavailable');
        }
    }

    /** Register as pre_system too: an omitted required filter must not bypass preflight. */
    public static function assertRequired(): void
    {
        if (is_cli() || ! AuthEpoch::enabled()) {
            return;
        }
        $filters = config('Filters');
        if (($filters->required['before'][0] ?? null) !== 'crbAuthEpoch'
            || ! in_array('crbAuthEpoch', $filters->required['after'] ?? [], true)
            || ($filters->aliases['crbAuthEpoch'] ?? null) !== self::class) {
            throw new RuntimeException('CORE auth epoch requires its first required filter and response guard.');
        }
    }

    private static function assertRouting(): void
    {
        $filters = config('Filters');
        $routes = service('routes')->loadRoutes();
        if ($routes->shouldAutoRoute()) {
            throw new RuntimeException('Auto-routing is unsupported in CORE auth epoch mode.');
        }
        foreach (['crbAkses' => CrbAkses::class, 'session' => \CodeIgniter\Shield\Filters\SessionAuth::class] as $alias => $class) {
            if (($filters->aliases[$alias] ?? null) !== $class) {
                throw new RuntimeException('Unsupported CORE auth epoch authorization alias.');
            }
        }
        $options = [];
        foreach (['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'TRACE', 'CONNECT', '*'] as $verb) {
            foreach ($routes->getRoutesOptions(null, $verb) as $route) {
                $options[] = $route['filter'] ?? [];
            }
        }
        foreach ([$filters->required, $filters->globals, $filters->methods, $filters->filters, $options] as $configured) {
            $aliases = [];
            array_walk_recursive($configured, static function ($value, $key) use (&$aliases): void {
                $aliases[] = $key;
                $aliases[] = $value;
            });
            foreach ($aliases as $alias) {
                if (is_string($alias) && in_array(PageCache::class, (array) ($filters->aliases[explode(':', $alias, 2)[0]] ?? $alias), true)) {
                    throw new RuntimeException('PageCache is unsupported in CORE auth epoch mode.');
                }
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ?ResponseInterface
    {
        try {
            return AuthEpoch::enabled() ? $response->noCache() : null;
        } catch (Throwable) {
            return $response->noCache();
        }
    }
}
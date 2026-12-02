<?php

declare(strict_types=1);

namespace Cirebonweb\Filters;

use Cirebonweb\Libraries\AuthEpoch;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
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
            $filters = config('Filters');
            foreach ([$filters->required, $filters->globals, $filters->methods, $filters->filters] as $configured) {
                $aliases = [];
                array_walk_recursive($configured, static function ($value, $key) use (&$aliases): void {
                    $aliases[] = $key;
                    $aliases[] = $value;
                });
                foreach ($aliases as $alias) {
                    if (is_string($alias) && in_array(PageCache::class, (array) ($filters->aliases[explode(':', $alias, 2)[0]] ?? $alias), true)) {
                        throw new \RuntimeException('PageCache is unsupported in CORE auth epoch mode.');
                    }
                }
            }
            $db = AuthEpoch::connection(auth()->getProvider());
            AuthEpoch::assertTransactional($db);
            service('response')->noCache();

            return null;
        } catch (Throwable) {
            log_message('warning', 'CORE auth epoch: refusing request with unavailable configuration or storage.');

            return service('response')->setStatusCode(503)->noCache()->setBody('Service unavailable');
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
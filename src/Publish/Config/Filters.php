<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use CodeIgniter\Shield\Filters\GroupFilter;
use CodeIgniter\Shield\Filters\SessionAuth;
use Cirebonweb\Filters\HtmlMinify;
use Cirebonweb\Filters\CrbAkses;

class Filters extends BaseFilters
{
    /**
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => \Cirebonweb\Filters\AjaxCsrf::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'minify'        => HtmlMinify::class,
        'session'       => SessionAuth::class,
        'group'         => GroupFilter::class,
        'crbAkses'      => CrbAkses::class,
        'crbAuthEpoch'  => \Cirebonweb\Filters\AuthEpochGuard::class,
    ];

    /**
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'crbAuthEpoch',
            'forcehttps', // Force Global Secure Requests
        ],
        'after' => [
            'crbAuthEpoch',
            'performance', // Performance Metrics
            'csrf', // Also runs for an authorization response returned by a before filter.
        ],
    ];

    /**
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            'csrf',
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            // 'secureheaders',
            'minify',
        ],
    ];

    /**
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [];
}

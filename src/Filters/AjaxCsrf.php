<?php

declare(strict_types=1);

namespace Cirebonweb\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Publishes the native session token only after native verification succeeds. */
final class AjaxCsrf extends CSRF
{
    private const REFRESH_HEADER = 'X-Cirebonweb-CSRF-Refresh';

    private ?RequestInterface $verified = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        $this->verified = null;
        $response = parent::before($request, $arguments);

        if ($response === null && $request instanceof IncomingRequest && $request->isAJAX()
            && $request->getHeaderLine('Sec-Fetch-Site') === 'same-origin'
            && in_array(strtoupper($request->getMethod()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && config('Security')->csrfProtection === 'session' && config('Security')->regenerate) {
            $this->verified = $request;
        }

        return $response;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $verified = $this->verified === $request;
        $this->verified = null;
        $response->removeHeader(self::REFRESH_HEADER);
        $status = $response->getStatusCode();
        if (! $verified || $status < 200 || ($status >= 300 && $status < 400)
            || $response->hasHeader('Location') || $response->hasHeader('Access-Control-Allow-Origin')
            || $response->hasHeader('Access-Control-Expose-Headers') || session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $response->setHeader('Cache-Control', 'private, no-store');
        $response->setHeader(self::REFRESH_HEADER, service('security')->getHash());

        return $response;
    }
}
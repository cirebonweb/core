<?php

namespace Cirebonweb\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CrbAkses implements FilterInterface
{
    /**
     * Terapkan kebijakan akses APP untuk modul route.
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (crb_access_version() !== 1) {
            return $this->beforeV2($request, $arguments);
        }

        if (! is_array($arguments) || count($arguments) !== 1 || ! is_string($arguments[0] ?? null) || trim($arguments[0]) === '') {
            throw new \InvalidArgumentException('Filter crbAkses memerlukan satu key modul.');
        }

        $module = $arguments[0];

        if (aksesModul($module)) {
            return null;
        }

        $modules = config('CrbAkses')->modules;
        if (($modules[$module] ?? null) === 'session') {
            return redirect()->route('login');
        }

        return service('response')
            ->setStatusCode(403)
            ->setBody('Forbidden');
    }

    private function beforeV2(RequestInterface $request, mixed $arguments): ?ResponseInterface
    {
        $api = $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest'
            || str_contains(strtolower($request->getHeaderLine('Accept')), 'json');
        if (crb_access_version() !== 2 || ! is_array($arguments) || ! array_is_list($arguments)
            || count($arguments) < 2 || count($arguments) > 4
            || ! is_string($arguments[0]) || trim($arguments[0]) === '' || ! in_array($arguments[1], ['lihat', 'kelola'], true)
            || (isset($arguments[2]) && ! in_array($arguments[2], ['session', 'api'], true))
            || (count($arguments) >= 3 && $arguments[2] === null)
            || (count($arguments) === 4 && (! is_string($arguments[3]) || trim($arguments[3]) === ''))) {
            log_message('error', 'CrbAkses: filter v2 memerlukan modul, level dan opsi yang valid.');

            return $this->denied(403, $api);
        }

        [$module, $level] = $arguments;
        $mode = $arguments[2] ?? null;
        $permission = $arguments[3] ?? null;
        $api = $api || $mode === 'api';
        $allowed = aksesModul($module, $level);
        if ($allowed && $mode === null) {
            return null;
        }

        $actor = crb_access_actor();
        if ($actor === null) {
            return $api ? $this->denied(401, true) : redirect()->route('login')->noCache();
        }

        if ($allowed && ($permission === null || $actor->can($permission))) {
            return null;
        }

        return $this->denied(403, $api);
    }

    private function denied(int $status, bool $api): ResponseInterface
    {
        $message = $status === 401 ? 'Unauthorized' : 'Forbidden';
        $response = service('response')->setStatusCode($status)->noCache();

        return $api ? $response->setJSON(['error' => $message]) : $response->setBody($message);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response->noCache();
    }
}

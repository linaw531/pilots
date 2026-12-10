<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expectedToken = trim((string) env('API_BEARER_TOKEN', ''));

        if (strlen($expectedToken) < 32) {
            return service('response')
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON([
                    'status'   => 503,
                    'error'    => 503,
                    'messages' => ['error' => 'API authentication is not configured.'],
                ]);
        }

        $authorization = trim($request->getHeaderLine('Authorization'));

        if (
            preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches) !== 1 ||
            ! hash_equals($expectedToken, $matches[1])
        ) {
            return service('response')
                ->setStatusCode(401)
                ->setHeader('WWW-Authenticate', 'Bearer realm="api"')
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON([
                    'status'   => 401,
                    'error'    => 401,
                    'messages' => ['error' => 'Bearer token tidak valid atau tidak dikirim.'],
                ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
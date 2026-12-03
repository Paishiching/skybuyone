<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Symfony\Component\HttpFoundation\Response;

class RewriteOrderPanelPath
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();
        if ($path === '/orderpanel' || ! str_starts_with($path, '/orderpanel/')) {
            return $next($request);
        }

        $remaining = substr($path, strlen('/orderpanel/'));
        if (in_array($remaining, ['login', 'logout'], true)) {
            return $next($request);
        }

        $rewrittenPath = $remaining === '' ? '/' : '/' . ltrim($remaining, '/');
        $request->attributes->set('orderpanel_staff', true);
        $request->server->set('PATH_INFO', $rewrittenPath);

        // Compiled route cache er matcher request-ke duplicate kore REQUEST_URI theke
        // path info ber kore. Tai REQUEST_URI-o rewrite korte hobe (query string rakhe).
        $originalUri = (string) $request->server->get('REQUEST_URI', '');
        $query = str_contains($originalUri, '?') ? '?' . explode('?', $originalUri, 2)[1] : '';
        $request->server->set('REQUEST_URI', $rewrittenPath . $query);

        foreach (['pathInfo' => $rewrittenPath, 'requestUri' => null, 'baseUrl' => null, 'basePath' => null] as $property => $value) {
            $ref = new \ReflectionProperty(SymfonyRequest::class, $property);
            $ref->setValue($request, $value);
        }

        URL::forceRootUrl($request->getSchemeAndHttpHost() . '/orderpanel');
        URL::forceScheme($request->getScheme());
        URL::useAssetOrigin($request->getSchemeAndHttpHost());

        return $next($request);
    }
}

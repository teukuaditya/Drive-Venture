<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class TrustTunnelHost
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();

        if ($host && ! in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $forwardedProto = $request->header('X-Forwarded-Proto');
            $isHttps = $request->isSecure()
                || $forwardedProto === 'https'
                || str_ends_with($host, '.trycloudflare.com')
                || str_ends_with($host, '.devtunnels.ms')
                || str_ends_with($host, '.ngrok-free.app')
                || str_ends_with($host, '.ngrok.io');
            $scheme = $isHttps ? 'https' : $request->getScheme();

            if ($isHttps) {
                $request->server->set('HTTPS', 'on');
                $request->server->set('SERVER_PORT', 443);
                $request->headers->set('X-Forwarded-Proto', 'https');
                URL::forceScheme('https');
            }

            URL::forceRootUrl($scheme.'://'.$host);
        }

        return $next($request);
    }
}

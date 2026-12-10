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
            $isHttps = $request->isSecure() || $forwardedProto === 'https' || str_ends_with($host, '.trycloudflare.com');
            $scheme = $isHttps ? 'https' : $request->getScheme();

            URL::forceRootUrl($scheme.'://'.$host);

            if ($isHttps) {
                URL::forceScheme('https');
            }
        }

        return $next($request);
    }
}

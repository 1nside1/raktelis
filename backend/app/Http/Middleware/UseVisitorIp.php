<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes $request->ip() return the visitor's real address, which the rate limits count by.
 *
 * On Render every request comes through Cloudflare, which writes the visitor's address in CF-Connecting-IP
 * and refuses requests where the visitor sent that header. X-Forwarded-For can be faked, so we replace it.
 */
class UseVisitorIp
{
    public function handle(Request $request, Closure $next): Response
    {
        // Always remove it, also when the Cloudflare header is missing (for example locally).
        $visitorIp = $request->headers->get('CF-Connecting-IP');
        $request->headers->remove('X-Forwarded-For');

        if ($visitorIp) {
            $request->headers->set('X-Forwarded-For', $visitorIp);
        }

        return $next($request);
    }
}

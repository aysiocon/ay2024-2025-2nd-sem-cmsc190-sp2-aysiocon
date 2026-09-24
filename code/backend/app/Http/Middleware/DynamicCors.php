<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DynamicCors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->header('Origin');

        // Check if the request has X-API-KEY
        if ($request->hasHeader('X-API-KEY') && $origin) {
            // If it’s a preflight request (OPTIONS)
            if ($request->getMethod() === 'OPTIONS') {
                $response = response('', 204);
            } else {
                $response = $next($request);
            }

            // Attach CORS headers to the response
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, PATCH');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With, X-API-KEY, Authorization');
            $response->headers->set('Access-Control-Allow-Credentials', 'true');

            return $response;
        }

        // If no X-API-KEY, proceed normally
        return $next($request);
    }
}

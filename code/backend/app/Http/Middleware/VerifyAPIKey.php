<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAPIKey
{
	/**
	 * Handle an incoming request.
	 *
	 * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
	 */
	public function handle(Request $request, Closure $next): Response
	{
		$invalidList = ['api/user', 'api/login', 'api/logout', 'api/register', 'api/diff/login', 'api/diff/logout', 'api/createtoken'];

		$invalid = in_array($request->path(),$invalidList);

		if ($request->is('api/*') && !$invalid) {
			
			$apiKey = config('app.API_KEY');
	
			$apiKeyIsValid = (
				filled($apiKey)
				&& $request->header('X-API-KEY') === $apiKey
			);
	
			if (!$apiKeyIsValid) {
				return response()->json([
					'success' => false,
					'message' => 'Access denied',
				], 403);
			}
		}
		


		return $next($request);
	}
}
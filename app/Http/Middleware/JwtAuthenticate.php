<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;


class JwtAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (! $user) {
                return response()->json(['status' => 'error', 'message' => 'User not found.'], 401);
            }

            if ($user->status !== 'active') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Account is suspended. Contact support.',
                ], 403);
            }
        } catch (TokenExpiredException) {
            return response()->json(['status' => 'error', 'message' => 'Token has expired.'], 401);
        } catch (TokenInvalidException) {
            return response()->json(['status' => 'error', 'message' => 'Token is invalid.'], 401);
        } catch (JWTException) {
            return response()->json(['status' => 'error', 'message' => 'Token is absent.'], 401);
        }

        return $next($request);
    }
}
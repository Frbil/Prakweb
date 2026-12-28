<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CreatorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'creator') {
            return response()->json([
                'message' => 'Creator role required.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}

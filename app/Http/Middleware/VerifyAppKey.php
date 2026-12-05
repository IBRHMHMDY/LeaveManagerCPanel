<?php

// app/Http/Middleware/VerifyAppKey.php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAppKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $validAppKey = (string) config('mobile.app_key');
        $sentKey = (string) $request->header('X-App-Key', '');
        if ($validAppKey === '' || $sentKey === '' || ! hash_equals($validAppKey, $sentKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid or missing App Key',
            ], 401);
        }

        return $next($request);
    }
}

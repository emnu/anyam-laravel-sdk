<?php

namespace Anyam\Sdk\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAnyamSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('anyam.signing_secret', '');
        $timestamp = (string) $request->header('X-Anyam-Timestamp', '');
        $signature = (string) $request->header('X-Anyam-Signature', '');

        if ($secret === '' || $timestamp === '' || $signature === '' || ! ctype_digit($timestamp)) {
            return response()->json(['message' => 'Missing Anyam HMAC signature headers.'], 401);
        }

        $tolerance = (int) config('anyam.signature_tolerance_seconds', 60);
        if (abs(time() - (int) $timestamp) > $tolerance) {
            return response()->json(['message' => 'Expired Anyam signature timestamp.'], 401);
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$request->getContent()}", $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid Anyam HMAC signature.'], 401);
        }

        return $next($request);
    }
}

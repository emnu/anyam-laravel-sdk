<?php

namespace Anyam\Sdk\Http\Middleware;

use Anyam\Sdk\AnyamManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWithAnyam
{
    public function __construct(
        private readonly AnyamManager $anyam,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->anyam->user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated via Anyam SSO.'], 401);
            }

            $request->session()->put('anyam.intended', $request->fullUrl());

            return redirect()->route('anyam.sso.redirect');
        }

        $request->setUserResolver(fn () => $user);
        Auth::setUser($user);

        return $next($request);
    }
}

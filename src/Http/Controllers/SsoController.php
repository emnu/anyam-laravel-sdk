<?php

namespace Anyam\Sdk\Http\Controllers;

use Anyam\Sdk\AnyamManager;
use Anyam\Sdk\Models\AnyamUserRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $verifier = Str::random(96);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        // Keep recent states keyed by state so multi-tab logins never clobber each other
        $states = $request->session()->get('anyam.oauth.states', []);
        $now = time();
        $states = array_filter($states, fn (array $item) => ($item['expires_at'] ?? 0) > $now);
        $states[$state] = [
            'verifier' => $verifier,
            'expires_at' => $now + 600,
        ];
        $request->session()->put('anyam.oauth.states', $states);

        $redirectUri = config('anyam.redirect_uri') ?: url('/auth/anyam/callback');

        $query = http_build_query([
            'client_id' => config('anyam.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => '',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        $authBase = rtrim((string) (config('anyam.auth_url') ?: config('anyam.url')), '/');

        return redirect()->away($authBase.'/oauth/authorize?'.$query);
    }

    public function callback(Request $request, AnyamManager $anyam): RedirectResponse
    {
        $incomingState = (string) $request->query('state', '');
        $states = $request->session()->get('anyam.oauth.states', []);
        $entry = $incomingState !== '' ? ($states[$incomingState] ?? null) : null;

        if (! is_array($entry) || ($entry['expires_at'] ?? 0) < time()) {
            // If already authenticated from an immediately preceding callback, redirect cleanly
            if ($anyam->check()) {
                return redirect()->to((string) $request->session()->pull('anyam.intended', url('/')));
            }

            abort(403, 'Invalid OAuth2 state.');
        }

        unset($states[$incomingState]);
        $request->session()->put('anyam.oauth.states', $states);

        $verifier = (string) $entry['verifier'];
        $redirectUri = config('anyam.redirect_uri') ?: url('/auth/anyam/callback');
        $internalUrl = config('anyam.internal_url');

        $tokenResponse = Http::asForm()->acceptJson()->post("{$internalUrl}/oauth/token", array_filter([
            'grant_type' => 'authorization_code',
            'client_id' => config('anyam.client_id'),
            'client_secret' => config('anyam.client_secret'),
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
            'code' => (string) $request->query('code', ''),
        ]));

        abort_unless($tokenResponse->successful(), 401, 'Failed to exchange Anyam authorization code: '.$tokenResponse->body());

        $accessToken = (string) $tokenResponse->json('access_token');

        $userInfoResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get("{$internalUrl}/api/v1/sso/userinfo", [
                'env' => config('anyam.environment', env('ANYAM_ENV', 'dev')),
            ]);

        abort_unless($userInfoResponse->successful(), 401, 'Failed to fetch Anyam SSO userinfo.');

        $intended = (string) $request->session()->pull('anyam.intended', url('/'));
        $request->session()->regenerate();
        $userInfo = $userInfoResponse->json();
        $anyam->login($userInfo, $accessToken);

        // Keep optional local anyam_users shadow table fresh on every SSO login
        if (isset($userInfo['sub']) && Schema::hasTable('anyam_users')) {
            AnyamUserRecord::updateOrCreate(
                ['id' => (string) $userInfo['sub']],
                [
                    'name' => (string) ($userInfo['name'] ?? ''),
                    'email' => (string) ($userInfo['email'] ?? ''),
                    'status' => 'active',
                    'synced_at' => now(),
                ],
            );
        }

        return redirect()->to($intended);
    }

    public function logout(Request $request, AnyamManager $anyam): RedirectResponse
    {
        $anyam->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(url('/'));
    }
}

<?php

namespace Anyam\Sdk;

use Anyam\Sdk\Auth\AnyamUser;
use Illuminate\Contracts\Session\Session;

class AnyamManager
{
    private const SESSION_USER_KEY = 'anyam.sso.user';

    private const SESSION_TOKEN_KEY = 'anyam.sso.access_token';

    public function __construct(
        private readonly Session $session,
    ) {}

    public function user(): ?AnyamUser
    {
        $raw = $this->session->get(self::SESSION_USER_KEY);
        if (! is_array($raw) || empty($raw['id'] ?? $raw['sub'] ?? null)) {
            return null;
        }

        return AnyamUser::fromUserInfo($raw);
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function hasPermission(string $key): bool
    {
        return $this->user()?->hasPermission($key) ?? false;
    }

    public function login(array $userInfo, string $accessToken): AnyamUser
    {
        $user = AnyamUser::fromUserInfo($userInfo);
        $this->session->put(self::SESSION_USER_KEY, $user->toArray());
        $this->session->put(self::SESSION_TOKEN_KEY, $accessToken);

        return $user;
    }

    public function logout(): void
    {
        $this->session->forget([self::SESSION_USER_KEY, self::SESSION_TOKEN_KEY]);
    }
}

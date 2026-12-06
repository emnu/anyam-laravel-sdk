<?php

namespace Anyam\Sdk\Auth;

use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\Authorizable;

class AnyamUser implements Authenticatable, AuthorizableContract
{
    use Authorizable;
    /**
     * @param  array<int, string>  $groups
     * @param  array<int, string>  $permissions
     * @param  array<int, array<string, mixed>>  $menus
     * @param  array<string, mixed>|null  $organization
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $status = 'active',
        public readonly ?array $organization = null,
        public readonly array $groups = [],
        public readonly array $permissions = [],
        public readonly array $menus = [],
    ) {}

    public static function fromUserInfo(array $payload): self
    {
        return new self(
            id: (string) ($payload['sub'] ?? $payload['id'] ?? ''),
            name: (string) ($payload['name'] ?? ''),
            email: (string) ($payload['email'] ?? ''),
            status: (string) ($payload['status'] ?? 'active'),
            organization: is_array($payload['organization'] ?? null) ? $payload['organization'] : null,
            groups: array_values($payload['groups'] ?? []),
            permissions: array_values($payload['permissions'] ?? []),
            menus: array_values($payload['menus'] ?? []),
        );
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissions, true);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'organization' => $this->organization,
            'groups' => $this->groups,
            'permissions' => $this->permissions,
            'menus' => $this->menus,
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void {}

    public function getRememberTokenName(): string
    {
        return '';
    }
}

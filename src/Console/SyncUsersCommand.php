<?php

namespace Anyam\Sdk\Console;

use Anyam\Sdk\Models\AnyamUserRecord;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class SyncUsersCommand extends Command
{
    protected $signature = 'anyam:sync-users';

    protected $description = 'Sync read-only Anyam Control Plane users into the local anyam_users shadow table for SQL JOINs';

    public function handle(): int
    {
        if (! Schema::hasTable('anyam_users')) {
            $this->error('Table anyam_users does not exist. Run: php artisan vendor:publish --tag=anyam-migrations && php artisan migrate');

            return self::FAILURE;
        }

        $appSlug = (string) config('anyam.app_slug');
        $envName = (string) config('anyam.env', env('ANYAM_ENV', 'dev'));
        $secret = (string) config('anyam.signing_secret');
        $internalUrl = rtrim((string) config('anyam.internal_url', config('anyam.url')), '/');

        if ($appSlug === '' || $secret === '' || $internalUrl === '') {
            $this->error('ANYAM_APP_SLUG, ANYAM_SIGNING_SECRET, and ANYAM_URL must be configured.');

            return self::FAILURE;
        }

        $timestamp = (string) time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$appSlug}.{$envName}", $secret);

        $response = Http::acceptJson()
            ->withHeaders([
                'X-Anyam-App' => $appSlug,
                'X-Anyam-Env' => $envName,
                'X-Anyam-Timestamp' => $timestamp,
                'X-Anyam-Signature' => $signature,
            ])
            ->get("{$internalUrl}/api/v1/sdk/users");

        if (! $response->successful()) {
            $this->error("Failed to sync users (HTTP {$response->status()}): ".$response->body());

            return self::FAILURE;
        }

        $users = $response->json('users', []);
        $now = now();

        foreach ($users as $u) {
            AnyamUserRecord::updateOrCreate(
                ['id' => (string) $u['id']],
                [
                    'name' => (string) ($u['name'] ?? ''),
                    'email' => (string) ($u['email'] ?? ''),
                    'status' => (string) ($u['status'] ?? 'active'),
                    'synced_at' => $now,
                ],
            );
        }

        $this->info('Synced '.count($users).' users into anyam_users shadow table.');

        return self::SUCCESS;
    }
}

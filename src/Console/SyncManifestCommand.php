<?php

namespace Anyam\Sdk\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncManifestCommand extends Command
{
    protected $signature = 'anyam:sync {--token= : Override ANYAM_TOKEN developer token}';

    protected $description = 'Validate local platform.json and sync permissions, menus, configs, and timers to Anyam Control Plane';

    public function handle(): int
    {
        $path = (string) config('anyam.manifest_path');
        if (! is_file($path)) {
            $this->error("platform.json not found at {$path}");

            return self::FAILURE;
        }

        $manifest = json_decode((string) file_get_contents($path), true);
        if (! is_array($manifest) || empty($manifest['app'])) {
            $this->error('Invalid platform.json: must be valid JSON containing "app" slug.');

            return self::FAILURE;
        }

        $token = (string) ($this->option('token') ?: config('anyam.developer_token'));
        if ($token === '') {
            $this->error('Missing ANYAM_TOKEN (or pass --token=anyam_pat_...).');

            return self::FAILURE;
        }

        $slug = (string) $manifest['app'];
        $url = config('anyam.internal_url')."/api/v1/apps/{$slug}/manifest";

        $response = Http::withToken($token)->acceptJson()->post($url, $manifest);

        if (! $response->successful()) {
            $this->error("Sync failed ({$response->status()}): ".$response->body());

            return self::FAILURE;
        }

        $summary = $response->json('summary', []);
        $this->info("Synced [{$slug}] to Anyam Control Plane: ".json_encode($summary));

        return self::SUCCESS;
    }
}

<?php

namespace Anyam\Sdk\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DoctorCommand extends Command
{
    protected $signature = 'anyam:doctor';

    protected $description = 'Verify Anyam Platform SDK configuration and Control Plane connectivity';

    public function handle(): int
    {
        $checks = [
            'ANYAM_URL' => (string) config('anyam.url'),
            'ANYAM_APP_SLUG' => (string) config('anyam.app_slug'),
            'ANYAM_CLIENT_ID' => config('anyam.client_id') ? 'set' : 'MISSING',
            'ANYAM_SIGNING_SECRET' => config('anyam.signing_secret') ? 'set' : 'MISSING',
            'platform.json' => is_file((string) config('anyam.manifest_path')) ? 'found' : 'MISSING',
        ];

        foreach ($checks as $label => $status) {
            $this->line(sprintf('  %-22s %s', $label.':', $status));
        }

        try {
            $res = Http::timeout(3)->get(config('anyam.internal_url').'/up');
            $this->info('Control Plane /up probe: HTTP '.$res->status());
        } catch (\Throwable $e) {
            $this->warn('Control Plane /up probe unreachable: '.$e->getMessage());
        }

        return self::SUCCESS;
    }
}

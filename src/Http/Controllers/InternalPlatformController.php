<?php

namespace Anyam\Sdk\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class InternalPlatformController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('anyam.app_slug'),
            'environment' => config('anyam.environment'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function diagnostics(): JsonResponse
    {
        $manifest = $this->readManifest();

        return response()->json([
            'status' => 'ok',
            'app' => config('anyam.app_slug'),
            'environment' => config('anyam.environment'),
            'manifest_version' => $manifest['version'] ?? null,
            'timers_declared' => count($manifest['timers'] ?? []),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    public function runTimer(Request $request, string $key): JsonResponse
    {
        $manifest = $this->readManifest();
        $timerDef = collect($manifest['timers'] ?? [])->firstWhere('key', $key);

        if (! is_array($timerDef) || empty($timerDef['command'])) {
            return response()->json([
                'status' => 'failed',
                'output' => "Timer [{$key}] is not declared in platform.json.",
            ], 404);
        }

        $start = microtime(true);

        try {
            $exitCode = Artisan::call((string) $timerDef['command']);
            $output = trim(Artisan::output());
            $durationMs = (int) round((microtime(true) - $start) * 1000);

            return response()->json([
                'status' => $exitCode === 0 ? 'succeeded' : 'failed',
                'exit_code' => $exitCode,
                'duration_ms' => $durationMs,
                'output' => $output !== '' ? $output : 'Completed with exit code 0.',
            ], $exitCode === 0 ? 200 : 500);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'failed',
                'duration_ms' => (int) round((microtime(true) - $start) * 1000),
                'output' => $e->getMessage(),
            ], 500);
        }
    }

    private function readManifest(): array
    {
        $path = (string) config('anyam.manifest_path');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}

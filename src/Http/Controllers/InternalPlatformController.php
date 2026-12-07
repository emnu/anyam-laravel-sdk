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

    public function logs(Request $request): JsonResponse
    {
        $level = strtolower((string) $request->query('level', 'all'));
        $limit = min(max((int) $request->query('lines', 100), 1), 500);

        $logFile = storage_path('logs/laravel.log');
        if (! is_file($logFile)) {
            $rotated = glob(storage_path('logs/laravel-*.log')) ?: [];
            rsort($rotated);
            $logFile = $rotated[0] ?? '';
        }

        if ($logFile === '' || ! is_file($logFile)) {
            return response()->json([
                'status' => 'ok',
                'app' => config('anyam.app_slug'),
                'environment' => config('anyam.environment'),
                'file' => null,
                'level' => $level,
                'entries' => [],
            ]);
        }

        $maxBytes = 262144; // Tail last 256 KB
        $size = filesize($logFile) ?: 0;
        $fh = fopen($logFile, 'rb');
        if ($fh === false) {
            return response()->json(['status' => 'error', 'message' => 'Unable to open log file.'], 500);
        }
        if ($size > $maxBytes) {
            fseek($fh, -$maxBytes, SEEK_END);
        }
        $raw = (string) stream_get_contents($fh);
        fclose($fh);

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $entries = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}[^\]]*)\]\s+([^\.\s]+)\.([A-Z]+):\s*(.*)$/', $line, $m)) {
                if ($current !== null) {
                    $entries[] = $current;
                }
                $current = [
                    'timestamp' => $m[1],
                    'env' => $m[2],
                    'level' => strtolower($m[3]),
                    'message' => $m[4],
                ];
            } elseif ($current !== null && $line !== '') {
                if (strlen($current['message']) < 2000) {
                    $current['message'] .= "\n".$line;
                }
            }
        }
        if ($current !== null) {
            $entries[] = $current;
        }

        $levelMap = [
            'error' => ['error', 'critical', 'alert', 'emergency'],
            'warning' => ['warning'],
            'info' => ['info', 'notice'],
            'debug' => ['debug'],
        ];

        if ($level !== 'all' && isset($levelMap[$level])) {
            $allowed = $levelMap[$level];
            $entries = array_values(array_filter(
                $entries,
                fn (array $e) => in_array($e['level'], $allowed, true),
            ));
        }

        $entries = array_slice($entries, -$limit);

        return response()->json([
            'status' => 'ok',
            'app' => config('anyam.app_slug'),
            'environment' => config('anyam.environment'),
            'file' => basename($logFile),
            'level' => $level,
            'count' => count($entries),
            'entries' => array_reverse($entries), // newest first
        ]);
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

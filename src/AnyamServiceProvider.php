<?php

namespace Anyam\Sdk;

use Anyam\Sdk\Auth\AnyamUser;
use Anyam\Sdk\Console\DoctorCommand;
use Anyam\Sdk\Console\SyncManifestCommand;
use Anyam\Sdk\Console\SyncUsersCommand;
use Anyam\Sdk\Http\Middleware\AuthenticateWithAnyam;
use Anyam\Sdk\Http\Middleware\RequireAnyamPermission;
use Anyam\Sdk\Http\Middleware\VerifyAnyamSignature;
use Illuminate\Contracts\Session\Session;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AnyamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/anyam.php', 'anyam');

        $this->app->scoped(AnyamManager::class, function ($app): AnyamManager {
            return new AnyamManager($app->make(Session::class));
        });
    }

    public function boot(Router $router): void
    {
        $this->publishes([
            __DIR__.'/../config/anyam.php' => config_path('anyam.php'),
        ], 'anyam-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'anyam-migrations');

        $router->aliasMiddleware('anyam.auth', AuthenticateWithAnyam::class);
        $router->aliasMiddleware('anyam.permission', RequireAnyamPermission::class);
        $router->aliasMiddleware('anyam.signed', VerifyAnyamSignature::class);

        $this->loadRoutesFrom(__DIR__.'/../routes/sso.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/internal.php');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Wire Laravel Gate so $user->can('permission.key') works natively for AnyamUser
        Gate::before(function ($user, string $ability): ?bool {
            if ($user instanceof AnyamUser) {
                return $user->hasPermission($ability) ? true : null;
            }

            return null;
        });

        // Auto-share Anyam SSO context & menus into Inertia if Inertia is installed
        if (class_exists(\Inertia\Inertia::class)) {
            \Inertia\Inertia::share('anyam', function (): array {
                /** @var AnyamManager $manager */
                $manager = $this->app->make(AnyamManager::class);
                $user = $manager->user();

                $prefix = (string) request()->header('X-Forwarded-Prefix', '');
                if ($prefix === '' && is_string(config('app.url'))) {
                    $prefix = (string) (parse_url((string) config('app.url'), PHP_URL_PATH) ?? '');
                }
                $basePath = $prefix !== '' && $prefix !== '/' ? '/'.trim($prefix, '/') : rtrim(request()->getBaseUrl(), '/');

                return [
                    'baseUrl' => $basePath,
                    'base_path' => $basePath,
                    'login_url' => $basePath.'/auth/anyam/redirect',
                    'logout_url' => $basePath.'/auth/anyam/logout',
                    'controlPlaneUrl' => config('anyam.url'),
                    'user' => $user?->toArray(),
                    'permissions' => $user?->permissions ?? [],
                    'menus' => $user?->menus ?? [],
                ];
            });
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncManifestCommand::class,
                SyncUsersCommand::class,
                DoctorCommand::class,
            ]);
        }
    }
}

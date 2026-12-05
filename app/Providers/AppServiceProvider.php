<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Aws\CommandInterface;
use Aws\Middleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Supabase Storage S3 tidak mendukung header x-amz-acl; hapus ACL sebelum request ditandatangani
        Storage::extend('s3', function ($app, array $config) {
            if (! empty($config['endpoint']) && (empty($config['key']) || empty($config['secret']))) {
                throw new \InvalidArgumentException(
                    'Konfigurasi S3/Supabase Storage belum lengkap: AWS_ACCESS_KEY_ID dan AWS_SECRET_ACCESS_KEY wajib diisi.'
                );
            }

            $adapter = $app['filesystem']->createS3Driver($config);

            if (! empty($config['omit_acl'])) {
                $adapter->getClient()->getHandlerList()->prependInit(
                    Middleware::mapCommand(function (CommandInterface $command) {
                        unset($command['ACL']);

                        return $command;
                    }),
                    'omit-s3-acl'
                );
            }

            return $adapter;
        });

        Blade::directive('rp', fn ($e) => "<?php echo e(\\App\\Support\\Fmt::rp({$e})); ?>");

        Paginator::defaultView('vendor.pagination.glass');

        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());

        // ---- RBAC: setiap permission didefinisikan sebagai Gate (dipakai @can, can: middleware, authorize) ----
        foreach (Role::allPermissions() as $permission) {
            Gate::define($permission, fn (User $user) => $user->is_active && $user->hasPermission($permission));
        }

        // ---- Rate limiting (anti brute-force / abuse) ----
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('api-auth', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
    }
}

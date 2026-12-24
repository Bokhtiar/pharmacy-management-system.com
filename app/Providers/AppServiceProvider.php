<?php

namespace App\Providers;

use App\Enums\PermissionCode;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StatefulGuard::class, fn () => Auth::guard('web'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->definePermissionGates();
        $this->configureRateLimiting();
        Paginator::defaultView('pagination.app');
    }

    /**
     * Make every permission code usable with Gate, @can and $user->can().
     */
    private function definePermissionGates(): void
    {
        foreach (PermissionCode::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $tooManyAttempts = fn (Request $request, array $headers): RedirectResponse => back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $headers['Retry-After']])]);

            return [
                Limit::perMinute(5)->by(Str::lower((string) $request->string('email')).'|'.$request->ip())->response($tooManyAttempts),
                Limit::perMinute(20)->by($request->ip())->response($tooManyAttempts),
            ];
        });
    }
}

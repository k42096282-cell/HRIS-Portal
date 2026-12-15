<?php

namespace App\Providers;

use App\Models\JobDescription;
use App\Models\User;
use App\Policies\JobDescriptionPolicy;
use App\Policies\UserProfilePolicy;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Repositories\Contracts\JobDescriptionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\AuditLogRepository;
use App\Repositories\Eloquent\JobDescriptionRepository;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind Repository interfaces to Eloquent implementations
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(JobDescriptionRepositoryInterface::class, JobDescriptionRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Explicit Security Policy mappings
        Gate::policy(JobDescription::class, JobDescriptionPolicy::class);
        Gate::policy(User::class, UserProfilePolicy::class);

        // Security Rate Limiters
        // 1. Strict Login Brute-force protection: 5 attempts per minute per IP/identifier
        RateLimiter::for('login', function (Request $request) {
            $key = ($request->input('identifier') ?? 'guest') . '|' . $request->ip();
            return Limit::perMinute(5)->by($key)->response(function () use ($request) {
                // Log brute force attempt to audit security trail
                app(\App\Services\AuditLoggerService::class)->logSecurityViolation(
                    reason: "Brute-force login rate limit exceeded from IP {$request->ip()} for identifier {$request->input('identifier')}"
                );
                return response()->json([
                    'message' => 'Too many login attempts. Please try again after 60 seconds.',
                    'retry_after' => 60
                ], 429);
            });
        });

        // 2. Password Reset OTP rate limiter: 3 requests per 10 minutes per IP
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinutes(10, 3)->by($request->ip());
        });

        // 3. General API limiter: 120 calls per minute per user / 60 for unauthenticated
        RateLimiter::for('api', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(120)->by($request->user()->id)
                : Limit::perMinute(60)->by($request->ip());
        });
    }
}

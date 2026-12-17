<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        \Laravel\Passport\Passport::$clientUuids = false;

        \Validator::extend('valid_destination_department', function($attribute, $value, $parameters) {
            $student = \App\Models\Student::find(request()->student_id);
             
            return ($student and $student->department_id != $value);
        });

        RateLimiter::for('security-api', function (Request $request) {
            $user = $request->user();

            if ($user) {
                $isAdmin = method_exists($user, 'hasAnyRole')
                    && $user->hasAnyRole((array) config('security.admin_roles', ['super-admin', 'system-developer']));
                $limit = $isAdmin
                    ? (int) config('security.rate_limits.admin', 90)
                    : (int) config('security.rate_limits.authenticated', 60);

                return Limit::perMinute(max(1, $limit))->by('user:'.$user->getAuthIdentifier());
            }

            return Limit::perMinute(max(1, (int) config('security.rate_limits.guest', 30)))
                ->by('ip:'.$request->ip());
        });

        RateLimiter::for('user-search-archive', function (Request $request) {
            $user = $request->user();
            $key = $user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$request->ip();

            return Limit::perMinute(max(1, (int) config('security.rate_limits.archive_user_search', 15)))
                ->by('archive-search:'.$key);
        });

        RateLimiter::for('user-search-system', function (Request $request) {
            $user = $request->user();
            $key = $user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$request->ip();

            return Limit::perMinute(max(1, (int) config('security.rate_limits.system_user_search', 15)))
                ->by('system-search:'.$key);
        });

    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //$this->app->register(TelescopeServiceProvider::class);
    }
}

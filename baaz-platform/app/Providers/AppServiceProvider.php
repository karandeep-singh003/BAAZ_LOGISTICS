<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePortalUser;
use App\Models\Industry;
use App\Models\Service;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Model::preventLazyLoading(! $this->app->isProduction());
        Route::aliasMiddleware('portal', EnsurePortalUser::class);
        \App\Filament\Look::register(); // admin-panel presentation defaults (badges, ₹, pop-up view cards)

        // ---------------------------------------------------------------- rate limits
        RateLimiter::for('forms', fn (Request $r) => [Limit::perMinute(6)->by($r->ip()), Limit::perDay(60)->by($r->ip())]);
        RateLimiter::for('tools', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        // emailed-code step: per pending sign-in (one office IP may have many staff signing in at once)
        RateLimiter::for('otp', fn (Request $r) => Limit::perMinute(6)->by('otp|'.$r->session()->get('otp_user_id', 'none').'|'.$r->ip()));
        RateLimiter::for('api-public', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('api-private', fn (Request $r) => Limit::perMinute(240)->by($r->user()?->id ?: $r->ip()));

        // ---------------------------------------------------------------- shared navigation data
        View::composer(['layouts.site', 'partials.*'], function ($view) {
            if (! Schema::hasTable('services')) {
                return;
            }
            // two tiny indexed queries, memoised for the request (the cache store only holds plain arrays)
            static $nav = null;
            $nav ??= [
                'services' => Service::where('is_active', true)->orderBy('sort')->get(['id', 'slug', 'code', 'title', 'icon', 'tagline']),
                'industries' => Industry::where('is_active', true)->orderBy('sort')->get(['id', 'slug', 'title', 'icon', 'tagline']),
            ];
            $view->with('navServices', $nav['services'])->with('navIndustries', $nav['industries']);
        });
    }
}

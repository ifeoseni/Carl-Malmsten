<?php

namespace App\Providers;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\ServiceCard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction()) {
            // One canonical HTTPS address, whatever host the request arrived on.
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }

        // Separate counters, keyed by account as well as address, so guesses cannot be spread across addresses.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(10)->by('email:'.Str::lower((string) $request->input('email'))),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) ($request->session()->get('mfa.user') ?: $request->ip())));

        // Every page using the site layout gets the header/footer menus automatically.
        View::composer('layouts.site', function ($view) {
            $ready = Schema::hasTable('menu_items');
            $view->with('headerMenu', $ready ? MenuItem::at('header')->where('is_active', true)->get() : collect());
            $view->with('footerMenu', $ready ? MenuItem::at('footer')->where('is_active', true)->get() : collect());
            $view->with('workLinks', $ready ? ServiceCard::where('is_active', true)->orderBy('order')->orderBy('id')->get() : collect());
            $view->with('hasResources', Schema::hasTable('pages') && Page::resources()->exists());
        });
    }
}

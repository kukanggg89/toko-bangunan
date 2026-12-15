<?php

namespace App\Providers;

use App\Models\StoreSetting;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CatalogService;
use App\Support\Rupiah;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('owner-writes', fn (Request $request): Limit => Limit::perMinute(60)->by('owner:'.($request->user()?->id ?? $request->ip())));
        RateLimiter::for('owner-sensitive', fn (Request $request): Limit => Limit::perMinute(10)->by('owner-sensitive:'.($request->user()?->id ?? $request->ip())));

        Blade::directive('rupiah', fn (string $amount): string => '<?php echo e(\\'.Rupiah::class.'::format('.$amount.')); ?>');

        View::composer(['components.layouts.*', 'store.*'], function ($view): void {
            $user = app(AuthService::class)->currentUser();

            $view->with([
                'storeSettings' => StoreSetting::values(),
                'currentUser' => $user,
                'canShop' => ! $user?->isOwner(),
                'cartCount' => $user === null ? 0 : app(CartService::class)->countFor($user->id),
                'globalCategories' => once(fn (): array => app(CatalogService::class)->categories()),
            ]);
        });
    }
}

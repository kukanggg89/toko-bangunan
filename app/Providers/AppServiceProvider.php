<?php

namespace App\Providers;

use App\Data\DemoStore;
use App\Services\AuthService;
use App\Services\CartService;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DemoStore::class);
    }

    public function boot(): void
    {
        Blade::directive('rupiah', fn (string $amount): string => '<?php echo e(\\'.Rupiah::class.'::format('.$amount.')); ?>');

        View::composer(['components.layouts.*', 'store.*', 'errors.*'], function ($view): void {
            $data = app(DemoStore::class)->read();
            $user = app(AuthService::class)->currentUser();

            $view->with([
                'storeSettings' => $data['settings'],
                'currentUser' => $user,
                'cartCount' => $user === null ? 0 : app(CartService::class)->countFor((int) $user['id']),
                'globalCategories' => $data['categories'],
            ]);
        });
    }
}

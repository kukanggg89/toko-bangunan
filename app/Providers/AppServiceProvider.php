<?php

namespace App\Providers;

use App\Data\DemoStore;
use App\Services\AuthService;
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
        View::composer('*', function ($view): void {
            $store = app(DemoStore::class);
            $auth = app(AuthService::class);
            $data = $store->read();
            $user = $auth->currentUser();

            $cartCount = 0;
            if ($user !== null) {
                foreach ($data['cart_items'] as $item) {
                    if ((int) $item['user_id'] === (int) $user['id']) {
                        $cartCount += (int) $item['quantity'];
                    }
                }
            }

            $view->with([
                'storeSettings' => $data['settings'],
                'currentUser' => $user,
                'cartCount' => $cartCount,
                'globalCategories' => $data['categories'],
            ]);
        });
    }
}

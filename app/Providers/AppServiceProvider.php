<?php

namespace App\Providers;

use App\Models\Notification as UserNotification;
use App\Models\Order;
use App\Observers\NotificationEmailObserver;
use App\Observers\OrderSmsObserver;
use App\Services\CartService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind the CartService as a singleton so the same instance is used throughout the request lifecycle.
        $this->app->singleton(CartService::class, function ($app) {
            return new CartService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        UserNotification::observe(NotificationEmailObserver::class);
        Order::observe(OrderSmsObserver::class);

        if (str_starts_with(request()->header('x-forwarded-proto', request()->getScheme()), 'https')) {
            URL::forceScheme('https');
        }

        // Share the CartService instance with all views, making it accessible as $cartService.
        // This is necessary for the cart icon badge ({{ $cartService->getCount() }}) in the navigation bar.
        view()->share('cartService', $this->app->make(CartService::class));

        view()->composer(['seller._sidebar', 'seller._mobile_nav'], function ($view): void {
            $user = auth()->user();
            $sellerNavCounts = ['messages' => 0, 'shipments' => 0, 'orders' => 0];

            if ($user?->role === 'seller') {
                $sellerNavCounts = request()->attributes->get('seller_navigation_counts');

                if ($sellerNavCounts === null) {
                    $unreadNotifications = $user->notifications()
                        ->where('is_read', false)
                        ->whereIn('type', ['message', 'order_update'])
                        ->selectRaw('type, COUNT(*) as aggregate')
                        ->groupBy('type')
                        ->pluck('aggregate', 'type');

                    $sellerNavCounts = [
                        'messages' => (int) $unreadNotifications->get('message', 0),
                        'shipments' => (int) $unreadNotifications->get('order_update', 0),
                        'orders' => Order::whereHas('items.product', function ($query) use ($user) {
                            $query->where('seller_id', $user->id);
                        })->whereIn('status', ['pending', 'processing'])->distinct()->count(),
                    ];

                    request()->attributes->set('seller_navigation_counts', $sellerNavCounts);
                }
            }

            $view->with('sellerNavCounts', $sellerNavCounts);
        });
    }
}
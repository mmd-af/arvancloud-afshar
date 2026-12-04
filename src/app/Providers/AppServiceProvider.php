<?php

namespace App\Providers;

use App\Contracts\Repositories\CapacityRepositoryInterface;
use App\Contracts\Repositories\CapacityRequestRepositoryInterface;
use App\Contracts\Repositories\CustomerLimitRepositoryInterface;
use App\Contracts\Repositories\CustomerRepositoryInterface;
use App\Contracts\Repositories\RequestEventRepositoryInterface;
use App\Repositories\CapacityRepository;
use App\Repositories\CapacityRequestRepository;
use App\Repositories\CustomerLimitRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\RequestEventRepository;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CapacityRepositoryInterface::class, CapacityRepository::class);
        $this->app->bind(CustomerLimitRepositoryInterface::class, CustomerLimitRepository::class);
        $this->app->bind(CapacityRequestRepositoryInterface::class, CapacityRequestRepository::class);
        $this->app->bind(RequestEventRepositoryInterface::class, RequestEventRepository::class);
        $this->app->bind(CustomerRepositoryInterface::class, CustomerRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FilamentTimezone::set(
            config('filament.timezone')
        );
    }
}

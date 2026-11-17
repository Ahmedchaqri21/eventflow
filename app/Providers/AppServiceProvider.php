<?php

namespace App\Providers;

use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\SimulatedPaymentGateway;
use App\Services\Payment\StripePaymentGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function () {
            $driver = config('services.payment.gateway', env('PAYMENT_GATEWAY', 'simulation'));

            return match ($driver) {
                'stripe' => new StripePaymentGateway(),
                default => new SimulatedPaymentGateway(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

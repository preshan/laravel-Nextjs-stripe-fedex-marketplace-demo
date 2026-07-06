<?php

namespace App\Providers;

use App\Contracts\Payment\PaymentGateway;
use App\Contracts\Shipping\ShippingCarrier;
use App\Events\OrderPaid;
use App\Listeners\CreateShippingLabel;
use App\Services\FedEx\FedExCarrier;
use App\Services\Payment\StripePaymentGateway;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ShippingCarrier::class, FedExCarrier::class);
        $this->app->bind(PaymentGateway::class, StripePaymentGateway::class);
    }

    public function boot(): void
    {
        Event::listen(OrderPaid::class, CreateShippingLabel::class);
    }
}

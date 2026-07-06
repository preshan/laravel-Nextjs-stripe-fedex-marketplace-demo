<?php

namespace App\Services;

use App\Services\Payment\StripePaymentGateway;

/**
 * Backward-compatible alias for StripePaymentGateway.
 *
 * @deprecated Prefer injecting App\Contracts\Payment\PaymentGateway
 */
class StripeService extends StripePaymentGateway {}

# Architecture

This fashion marketplace demo uses a layered Laravel API with explicit contracts for external integrations. Payment and shipping are decoupled via domain events.

## Layers

```
HTTP (Controllers, FormRequests, Resources)
        ↓
Application Services (OrderService, OrderPaymentService)
        ↓
Contracts (PaymentGateway, ShippingCarrier)
        ↓
Integrations (StripePaymentGateway, FedExCarrier)
        ↓
Infrastructure (HTTP clients, storage, Stripe SDK)
```

## Core flows

### Checkout

1. `CheckoutController` validates input via `CheckoutRequest`.
2. `OrderService` builds an `Order` from `CheckoutData` + `ShippingAddress` DTOs.
3. `ShippingCarrier::quote()` re-rates shipping server-side before persisting totals.
4. `PaymentGateway::createCheckoutSession()` returns Stripe Checkout or demo URL.

### Payment fulfillment

1. Stripe webhook, session confirm, or demo completion calls `StripePaymentGateway`.
2. `OrderPaymentService::completePayment()` updates the order and dispatches `OrderPaid`.
3. `CreateShippingLabel` listener calls `ShippingCarrier::createLabel()` — payment no longer depends on FedEx.

```mermaid
sequenceDiagram
    participant Stripe as StripePaymentGateway
    participant Pay as OrderPaymentService
    participant Event as OrderPaid
    participant Ship as CreateShippingLabel
    participant FedEx as FedExCarrier

    Stripe->>Pay: completePayment(order, attrs)
    Pay->>Event: dispatch
    Event->>Ship: handle
    Ship->>FedEx: createLabel(order)
```

## FedEx module

`app/Services/FedEx/` splits the former monolithic service:

| Class | Responsibility |
|-------|----------------|
| `FedExAuthClient` | OAuth token + cache |
| `FedExRateClient` | Rate quotes API |
| `FedExShipClient` | Shipment / label API |
| `FedExZoneResolver` | Zone fallback pricing |
| `FedExLabelRenderer` | HTML fallback labels |
| `FedExServiceCatalog` | Service code mapping |
| `FedExCarrier` | `ShippingCarrier` implementation |

`FedExService` remains as a backward-compatible alias extending `FedExCarrier`.

## Contracts & bindings

Registered in `AppServiceProvider`:

- `ShippingCarrier` → `FedExCarrier`
- `PaymentGateway` → `StripePaymentGateway`
- `OrderPaid` → `CreateShippingLabel`

Swap implementations by changing bindings (e.g. `UpsCarrier`, `PayPalGateway`) without touching checkout code.

## DTOs

- `ShippingAddress` — normalized address for quotes and orders
- `CheckoutData` — typed checkout payload from validated requests

## Testing

- Pest feature tests hit HTTP endpoints with sqlite `:memory:` database.
- Unit tests cover FedEx zone logic, settlement, and payment fulfillment.
- `composer test:coverage` enforces ≥70% line coverage via PCOV.

## Demo vs production

- `APP_DEMO_MODE=true` allows `complete-demo` without live Stripe.
- Missing credentials fall back to zone-based shipping rates and HTML labels.
- FedEx sandbox retries invalid addresses with a known-good test recipient.

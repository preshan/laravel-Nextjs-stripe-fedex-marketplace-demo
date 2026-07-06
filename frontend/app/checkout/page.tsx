"use client";

import { FormEvent, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { createCheckout, quoteShipping } from "@/lib/api";
import { useCart } from "@/lib/cart";
import type { ShippingOption } from "@/lib/types";

const emptyAddress = {
  line1: "",
  line2: "",
  city: "",
  state: "",
  postal_code: "",
  country: "US",
};

export default function CheckoutPage() {
  const router = useRouter();
  const { items, clear } = useCart();
  const [customer, setCustomer] = useState({
    name: "",
    email: "",
    phone: "",
  });
  const [address, setAddress] = useState(emptyAddress);
  const [options, setOptions] = useState<ShippingOption[]>([]);
  const [zone, setZone] = useState("");
  const [quoteSource, setQuoteSource] = useState("");
  const [service, setService] = useState("");
  const [loadingQuote, setLoadingQuote] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [stripeCheckoutUrl, setStripeCheckoutUrl] = useState("");
  const [error, setError] = useState("");

  const cartItems = useMemo(
    () => items.map((item) => ({ product_id: item.product.id, quantity: item.quantity })),
    [items]
  );

  async function handleQuote() {
    setError("");
    setLoadingQuote(true);
    try {
      const response = await quoteShipping({ address, items: cartItems });
      setOptions(response.data.options);
      setZone(response.data.zone);
      setQuoteSource(response.data.source);
      setService(response.data.options[0]?.service_code || "");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Unable to quote shipping");
    } finally {
      setLoadingQuote(false);
    }
  }

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    setError("");
    setSubmitting(true);
    try {
      const response = await createCheckout({
        customer,
        shipping_address: address,
        shipping_service: service,
        items: cartItems,
      });

      const checkout = response.data.checkout;
      const orderNumber = response.data.order.order_number;

      if (response.data.access_token) {
        sessionStorage.setItem(`order_access_${orderNumber}`, response.data.access_token);
      }

      if (checkout.mode === "demo") {
        clear();
        router.push(`/checkout/success?order=${orderNumber}&demo=1`);
        return;
      }

      if (!checkout.checkout_url) {
        throw new Error("Stripe checkout URL was not returned.");
      }

      setStripeCheckoutUrl(checkout.checkout_url);
      window.location.assign(checkout.checkout_url);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Checkout failed");
      setSubmitting(false);
    }
  }

  if (items.length === 0) {
    return (
      <div className="container" style={{ padding: "2rem 0" }}>
        <div className="panel">
          <p className="muted">Add items to your cart before checkout.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="container" style={{ padding: "2rem 0 3rem" }}>
      <h1>Checkout</h1>
      {error ? <div className="alert">{error}</div> : null}
      <form className="layout-2" onSubmit={handleSubmit}>
        <div className="stack">
          <div className="panel stack">
            <h3>Customer</h3>
            <div className="form-grid">
              <label className="full">
                Full name
                <input
                  required
                  value={customer.name}
                  onChange={(e) => setCustomer({ ...customer, name: e.target.value })}
                />
              </label>
              <label>
                Email
                <input
                  required
                  type="email"
                  value={customer.email}
                  onChange={(e) => setCustomer({ ...customer, email: e.target.value })}
                />
              </label>
              <label>
                Phone
                <input
                  value={customer.phone}
                  onChange={(e) => setCustomer({ ...customer, phone: e.target.value })}
                />
              </label>
            </div>
          </div>

          <div className="panel stack">
            <h3>Shipping address</h3>
            <div className="form-grid">
              <label className="full">
                Address line 1
                <input
                  required
                  value={address.line1}
                  onChange={(e) => setAddress({ ...address, line1: e.target.value })}
                />
              </label>
              <label className="full">
                Address line 2
                <input
                  value={address.line2}
                  onChange={(e) => setAddress({ ...address, line2: e.target.value })}
                />
              </label>
              <label>
                City
                <input
                  required
                  value={address.city}
                  onChange={(e) => setAddress({ ...address, city: e.target.value })}
                />
              </label>
              <label>
                State / Region
                <input
                  required
                  value={address.state}
                  onChange={(e) => setAddress({ ...address, state: e.target.value })}
                  placeholder="NY, CA, Greater London..."
                />
              </label>
              <label>
                Postal code
                <input
                  required
                  value={address.postal_code}
                  onChange={(e) =>
                    setAddress({ ...address, postal_code: e.target.value })
                  }
                />
              </label>
              <label>
                Country
                <select
                  value={address.country}
                  onChange={(e) => setAddress({ ...address, country: e.target.value })}
                >
                  <option value="US">United States</option>
                  <option value="CA">Canada</option>
                  <option value="GB">United Kingdom</option>
                  <option value="FR">France</option>
                  <option value="DE">Germany</option>
                  <option value="NG">Nigeria</option>
                  <option value="GH">Ghana</option>
                </select>
              </label>
            </div>
            <button
              className="btn secondary"
              type="button"
              onClick={handleQuote}
              disabled={loadingQuote}
            >
              {loadingQuote ? "Calculating..." : "Calculate FedEx shipping"}
            </button>
          </div>
        </div>

        <div className="panel stack">
          <h3>Order summary</h3>
          {items.map((item) => (
            <div className="row" key={item.product.id}>
              <span>
                {item.product.name} × {item.quantity}
              </span>
              <span className="price">
                {item.product.currency}{" "}
                {((item.product.price_cents * item.quantity) / 100).toFixed(2)}
              </span>
            </div>
          ))}

          {zone ? (
            <p className="muted">
              Shipping zone: <strong>{zone}</strong>
              {quoteSource ? (
                <>
                  {" "}
                  · source: <strong>{quoteSource}</strong>
                </>
              ) : null}
            </p>
          ) : null}

          {options.length > 0 ? (
            <div className="stack">
              {options.map((option) => (
                <label key={option.service_code} style={{ gridTemplateColumns: "auto 1fr" }}>
                  <span style={{ display: "flex", gap: "0.6rem", alignItems: "center" }}>
                    <input
                      type="radio"
                      name="service"
                      checked={service === option.service_code}
                      onChange={() => setService(option.service_code)}
                    />
                    <span>
                      {option.service}
                      <div className="muted">ETA {option.eta_days} days</div>
                    </span>
                  </span>
                  <strong className="price" style={{ justifySelf: "end" }}>
                    {option.formatted}
                  </strong>
                </label>
              ))}
            </div>
          ) : (
            <p className="muted">Enter an address and calculate shipping rates.</p>
          )}

          <button className="btn" type="submit" disabled={submitting || !service}>
            {submitting ? "Redirecting..." : "Pay with Stripe"}
          </button>
          {stripeCheckoutUrl ? (
            <p className="muted">
              If you are not redirected automatically,{" "}
              <a href={stripeCheckoutUrl}>continue to Stripe Checkout</a>.
            </p>
          ) : null}
          <p className="muted">
            Stripe Checkout is used when keys are configured. In local demo mode you can
            also complete payment from the success page without a webhook.
          </p>
        </div>
      </form>
    </div>
  );
}

"use client";

import { Suspense, useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import Link from "next/link";
import { completeDemoOrder, confirmCheckout, getOrder } from "@/lib/api";
import { useCart } from "@/lib/cart";
import type { Order } from "@/lib/types";

function SuccessContent() {
  const params = useSearchParams();
  const { clear } = useCart();
  const orderNumber = params.get("order") || "";
  const sessionId = params.get("session_id") || "";
  const isDemo = params.get("demo") === "1";
  const [order, setOrder] = useState<Order | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    if (!orderNumber && !sessionId) return;

    async function load() {
      try {
        if (isDemo && orderNumber) {
          const paid = await completeDemoOrder(orderNumber);
          setOrder(paid.data);
          clear();
          return;
        }

        if (sessionId) {
          const confirmed = await confirmCheckout(sessionId, orderNumber || undefined);
          setOrder(confirmed.data);
          clear();
          return;
        }

        const accessToken =
          typeof window !== "undefined"
            ? sessionStorage.getItem(`order_access_${orderNumber}`) || undefined
            : undefined;

        const response = await getOrder(orderNumber, accessToken);
        setOrder(response.data);
        if (response.data.payment_status === "paid") {
          clear();
        }
      } catch (e) {
        setError(e instanceof Error ? e.message : "Unable to load order");
      }
    }

    load();
  }, [orderNumber, sessionId, isDemo, clear]);

  return (
    <>
      {error ? <div className="alert">{error}</div> : null}
      {!order && !error ? <p className="muted">Confirming order...</p> : null}
      {order ? (
        <div className="panel stack">
          <div className="success">
            Order <strong>{order.order_number}</strong> is {order.payment_status}.
          </div>
          <div className="row">
            <span className="muted">Total charged</span>
            <strong className="price">{order.formatted_total}</strong>
          </div>
          <div className="row">
            <span className="muted">Settlement amount</span>
            <strong>{order.settlement.formatted}</strong>
          </div>
          {order.customer ? (
            <div>
              <h3>Customer from Stripe</h3>
              <p style={{ margin: 0 }}>
                {order.customer.name} · {order.customer.email}
              </p>
              <p className="muted" style={{ margin: "0.3rem 0 0" }}>
                Stripe customer: {order.customer.stripe_customer_id}
              </p>
            </div>
          ) : null}
          {order.shipping_label ? (
            <div>
              <h3>FedEx packaging label</h3>
              <p className="muted" style={{ marginTop: 0 }}>
                Tracking: {order.shipping_label.tracking_number}
                {order.shipping_label.label_source_label
                  ? ` · ${order.shipping_label.label_source_label}`
                  : ""}
              </p>
              <a
                className="btn"
                href={order.shipping_label.label_url}
                target="_blank"
                rel="noreferrer"
              >
                Print label
              </a>
            </div>
          ) : (
            <p className="muted">
              Label will appear after the Stripe webhook marks payment complete.
            </p>
          )}
          <Link className="btn secondary" href="/admin">
            Open admin panel
          </Link>
        </div>
      ) : null}
    </>
  );
}

export default function CheckoutSuccessPage() {
  return (
    <div className="container" style={{ padding: "2rem 0 3rem" }}>
      <h1>Payment complete</h1>
      <Suspense fallback={<p className="muted">Confirming order...</p>}>
        <SuccessContent />
      </Suspense>
    </div>
  );
}

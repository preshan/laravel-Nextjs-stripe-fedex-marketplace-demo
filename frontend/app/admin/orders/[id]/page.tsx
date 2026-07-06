"use client";

import { useEffect, useState } from "react";
import { useParams } from "next/navigation";
import { AdminShell } from "@/components/AdminShell";
import { adminCreateLabel, adminOrder } from "@/lib/api";
import { getAdminToken } from "@/lib/admin";
import type { Order } from "@/lib/types";

export default function AdminOrderDetailPage() {
  const params = useParams<{ id: string }>();
  const [order, setOrder] = useState<Order | null>(null);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");

  useEffect(() => {
    const token = getAdminToken();
    if (!token) {
      setError("Please login from the admin orders page first.");
      return;
    }

    adminOrder(token, params.id)
      .then((res) => setOrder(res.data))
      .catch((e) => setError(e.message));
  }, [params.id]);

  async function createLabel(force = false) {
    const token = getAdminToken();
    if (!token || !order) return;
    try {
      const response = await adminCreateLabel(token, order.id, force);
      setMessage(
        `Label ${force ? "regenerated" : "created"}: ${response.data.tracking_number} (${response.data.label_format})`
      );
      const refreshed = await adminOrder(token, order.id);
      setOrder(refreshed.data);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Label creation failed");
    }
  }

  return (
    <AdminShell>
      {error ? <div className="alert">{error}</div> : null}
      {message ? <div className="success">{message}</div> : null}
      {order ? (
        <div className="layout-2">
          <div className="panel stack">
            <h2>{order.order_number}</h2>
            <div className="row">
              <span className="muted">Payment</span>
              <span className={`pill ${order.payment_status === "paid" ? "paid" : ""}`}>
                {order.payment_status}
              </span>
            </div>
            <div className="row">
              <span className="muted">Total</span>
              <strong className="price">{order.formatted_total}</strong>
            </div>
            <div className="row">
              <span className="muted">Settlement</span>
              <strong>
                {order.settlement.formatted} @ {order.settlement.rate}
              </strong>
            </div>
            <div>
              <h3>Items</h3>
              {order.items?.map((item) => (
                <div className="row" key={item.id}>
                  <span>
                    {item.product_name} × {item.quantity}
                  </span>
                  <span>
                    {item.currency} {(item.line_total_cents / 100).toFixed(2)}
                  </span>
                </div>
              ))}
            </div>
          </div>

          <div className="stack">
            <div className="panel stack">
              <h3>Customer (from Stripe)</h3>
              <p style={{ margin: 0 }}>
                {order.customer?.name || order.shipping_address.name}
              </p>
              <p className="muted" style={{ margin: 0 }}>
                {order.customer?.email || order.shipping_address.email}
              </p>
              <p className="muted" style={{ margin: 0 }}>
                Stripe ID: {order.customer?.stripe_customer_id || "—"}
              </p>
              <pre
                style={{
                  whiteSpace: "pre-wrap",
                  fontFamily: "ui-monospace, monospace",
                  fontSize: "0.8rem",
                  color: "var(--muted)",
                  margin: 0,
                }}
              >
                {JSON.stringify(order.customer?.stripe_payload || {}, null, 2)}
              </pre>
            </div>

            <div className="panel stack">
              <h3>Shipping / packaging</h3>
              <p className="muted" style={{ margin: 0 }}>
                {order.shipping_service} · zone {order.shipping_zone}
              </p>
              <p style={{ margin: 0 }}>
                {[
                  order.shipping_address.line1,
                  order.shipping_address.city,
                  order.shipping_address.state,
                  order.shipping_address.postal_code,
                  order.shipping_address.country,
                ]
                  .filter(Boolean)
                  .join(", ")}
              </p>
              {order.shipping_label ? (
                <>
                  <p className="muted" style={{ margin: 0 }}>
                    Tracking: {order.shipping_label.tracking_number}
                    {order.shipping_label.is_demo ? " (sandbox)" : ""}
                    {order.shipping_label.label_source_label ? (
                      <>
                        <br />
                        <span className="pill paid">{order.shipping_label.label_source_label}</span>
                      </>
                    ) : null}
                    {order.shipping_label.label_format
                      ? ` · ${order.shipping_label.label_format}`
                      : ""}
                  </p>
                  <a
                    className="btn"
                    href={order.shipping_label.label_url}
                    target="_blank"
                    rel="noreferrer"
                  >
                    Print FedEx label
                  </a>
                  <button
                    className="btn secondary"
                    type="button"
                    onClick={() => createLabel(true)}
                  >
                    Regenerate from FedEx sandbox
                  </button>
                </>
              ) : (
                <button className="btn" type="button" onClick={() => createLabel(false)}>
                  Generate FedEx label
                </button>
              )}
            </div>
          </div>
        </div>
      ) : null}
    </AdminShell>
  );
}

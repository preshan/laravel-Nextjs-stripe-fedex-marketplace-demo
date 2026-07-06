"use client";

import { FormEvent, useEffect, useState } from "react";
import Link from "next/link";
import { AdminShell } from "@/components/AdminShell";
import { adminLogin, adminOrders } from "@/lib/api";
import { getAdminToken, setAdminToken } from "@/lib/admin";
import type { Order } from "@/lib/types";

export default function AdminOrdersPage() {
  const [token, setToken] = useState("");
  const [email, setEmail] = useState("admin@marketplace.demo");
  const [password, setPassword] = useState("password");
  const [orders, setOrders] = useState<Order[]>([]);
  const [error, setError] = useState("");

  useEffect(() => {
    const existing = getAdminToken();
    if (existing) {
      setToken(existing);
      loadOrders(existing);
    }
  }, []);

  async function loadOrders(authToken: string) {
    try {
      const response = await adminOrders(authToken);
      setOrders(response.data);
      setError("");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to load orders");
    }
  }

  async function handleLogin(event: FormEvent) {
    event.preventDefault();
    try {
      const response = await adminLogin(email, password);
      setAdminToken(response.data.token);
      setToken(response.data.token);
      await loadOrders(response.data.token);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Login failed");
    }
  }

  if (!token) {
    return (
      <AdminShell>
        <form className="panel stack" onSubmit={handleLogin} style={{ maxWidth: 420 }}>
          <h3>Admin login</h3>
          {error ? <div className="alert">{error}</div> : null}
          <label>
            Email
            <input value={email} onChange={(e) => setEmail(e.target.value)} />
          </label>
          <label>
            Password
            <input
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
            />
          </label>
          <button className="btn" type="submit">
            Sign in
          </button>
        </form>
      </AdminShell>
    );
  }

  return (
    <AdminShell>
      {error ? <div className="alert">{error}</div> : null}
      <div className="panel">
        <table className="table">
          <thead>
            <tr>
              <th>Order</th>
              <th>Customer</th>
              <th>Payment</th>
              <th>Total</th>
              <th>Settlement</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {orders.map((order) => (
              <tr key={order.id}>
                <td>
                  <strong>{order.order_number}</strong>
                  <div className="muted">{order.shipping_zone}</div>
                </td>
                <td>
                  {order.customer?.name || order.shipping_address.name}
                  <div className="muted">
                    {order.customer?.email || order.shipping_address.email}
                  </div>
                </td>
                <td>
                  <span className={`pill ${order.payment_status === "paid" ? "paid" : ""}`}>
                    {order.payment_status}
                  </span>
                </td>
                <td className="price">{order.formatted_total}</td>
                <td>{order.settlement.formatted}</td>
                <td>
                  <Link className="btn secondary" href={`/admin/orders/${order.id}`}>
                    Details
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AdminShell>
  );
}

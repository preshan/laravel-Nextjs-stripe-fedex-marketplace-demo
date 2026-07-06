"use client";

import { useEffect, useState } from "react";
import { AdminShell } from "@/components/AdminShell";
import { adminCustomers } from "@/lib/api";
import { getAdminToken } from "@/lib/admin";

type CustomerRow = {
  id: number;
  email: string;
  name: string | null;
  phone: string | null;
  stripe_customer_id: string | null;
  stripe_payload: Record<string, unknown> | null;
  orders_count: number;
};

export default function AdminCustomersPage() {
  const [customers, setCustomers] = useState<CustomerRow[]>([]);
  const [error, setError] = useState("");

  useEffect(() => {
    const token = getAdminToken();
    if (!token) {
      setError("Please login from the admin orders page first.");
      return;
    }

    adminCustomers(token)
      .then((res) => setCustomers(res.data))
      .catch((e) => setError(e.message));
  }, []);

  return (
    <AdminShell>
      {error ? <div className="alert">{error}</div> : null}
      <div className="panel">
        <table className="table">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Stripe ID</th>
              <th>Orders</th>
              <th>Stripe payload</th>
            </tr>
          </thead>
          <tbody>
            {customers.map((customer) => (
              <tr key={customer.id}>
                <td>
                  <strong>{customer.name || "—"}</strong>
                  <div className="muted">{customer.email}</div>
                  <div className="muted">{customer.phone}</div>
                </td>
                <td>{customer.stripe_customer_id}</td>
                <td>{customer.orders_count}</td>
                <td>
                  <pre
                    style={{
                      whiteSpace: "pre-wrap",
                      fontFamily: "ui-monospace, monospace",
                      fontSize: "0.75rem",
                      margin: 0,
                      color: "var(--muted)",
                    }}
                  >
                    {JSON.stringify(customer.stripe_payload || {}, null, 2)}
                  </pre>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AdminShell>
  );
}

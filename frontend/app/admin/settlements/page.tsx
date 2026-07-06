"use client";

import { useEffect, useState } from "react";
import { AdminShell } from "@/components/AdminShell";
import { adminSettlements } from "@/lib/api";
import { getAdminToken } from "@/lib/admin";

type SettlementData = {
  by_currency: Array<{
    currency: string;
    orders_count: number;
    gross: number;
    settlement: number;
    settlement_currency: string;
    avg_rate: number;
  }>;
  totals: {
    paid_orders: number;
    settlement_currency: string;
    settlement_total: number;
  };
  note: string;
};

export default function AdminSettlementsPage() {
  const [data, setData] = useState<SettlementData | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    const token = getAdminToken();
    if (!token) {
      setError("Please login from the admin orders page first.");
      return;
    }

    adminSettlements(token)
      .then((res) => setData(res.data))
      .catch((e) => setError(e.message));
  }, []);

  return (
    <AdminShell>
      {error ? <div className="alert">{error}</div> : null}
      {data ? (
        <div className="stack">
          <div className="panel stack">
            <h3>Settlement overview</h3>
            <p className="muted" style={{ marginTop: 0 }}>
              {data.note}
            </p>
            <div className="row">
              <span className="muted">Paid orders</span>
              <strong>{data.totals.paid_orders}</strong>
            </div>
            <div className="row">
              <span className="muted">Total settlement ({data.totals.settlement_currency})</span>
              <strong className="price">
                {data.totals.settlement_currency} {data.totals.settlement_total.toFixed(2)}
              </strong>
            </div>
          </div>

          <div className="panel">
            <table className="table">
              <thead>
                <tr>
                  <th>Order currency</th>
                  <th>Orders</th>
                  <th>Gross</th>
                  <th>Avg rate</th>
                  <th>Settlement</th>
                </tr>
              </thead>
              <tbody>
                {data.by_currency.map((row) => (
                  <tr key={row.currency}>
                    <td>{row.currency}</td>
                    <td>{row.orders_count}</td>
                    <td>
                      {row.currency} {row.gross.toFixed(2)}
                    </td>
                    <td>{row.avg_rate}</td>
                    <td className="price">
                      {row.settlement_currency} {row.settlement.toFixed(2)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      ) : null}
    </AdminShell>
  );
}

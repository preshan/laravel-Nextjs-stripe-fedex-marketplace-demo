"use client";

import Link from "next/link";
import { useCart } from "@/lib/cart";

export default function CartPage() {
  const { items, update, remove } = useCart();

  const totals = items.reduce<Record<string, number>>((acc, item) => {
    acc[item.product.currency] =
      (acc[item.product.currency] || 0) + item.product.price_cents * item.quantity;
    return acc;
  }, {});

  return (
    <div className="container" style={{ padding: "2rem 0 3rem" }}>
      <h1>Shopping cart</h1>
      {items.length === 0 ? (
        <div className="panel">
          <p className="muted">Your cart is empty.</p>
          <Link className="btn" href="/">
            Continue shopping
          </Link>
        </div>
      ) : (
        <div className="layout-2">
          <div className="panel">
            <table className="table">
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Qty</th>
                  <th>Price</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {items.map((item) => (
                  <tr key={item.product.id}>
                    <td>
                      <strong>{item.product.name}</strong>
                      <div className="muted">{item.product.designer}</div>
                    </td>
                    <td>
                      <input
                        type="number"
                        min={1}
                        value={item.quantity}
                        style={{ width: 72 }}
                        onChange={(e) =>
                          update(item.product.id, Number(e.target.value) || 1)
                        }
                      />
                    </td>
                    <td className="price">{item.product.formatted_price}</td>
                    <td>
                      <button
                        className="btn secondary"
                        type="button"
                        onClick={() => remove(item.product.id)}
                      >
                        Remove
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="panel stack">
            <h3>Summary</h3>
            {Object.entries(totals).map(([currency, cents]) => (
              <div className="row" key={currency}>
                <span className="muted">Subtotal ({currency})</span>
                <strong className="price">
                  {currency} {(cents / 100).toFixed(2)}
                </strong>
              </div>
            ))}
            <p className="muted">
              Shipping is calculated at checkout from your address (country + region).
            </p>
            <Link className="btn" href="/checkout">
              Proceed to checkout
            </Link>
          </div>
        </div>
      )}
    </div>
  );
}

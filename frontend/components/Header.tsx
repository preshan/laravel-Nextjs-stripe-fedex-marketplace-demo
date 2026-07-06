"use client";

import Link from "next/link";
import { useCart } from "@/lib/cart";

export function Header() {
  const { count } = useCart();

  return (
    <header className="site-header">
      <div className="container nav">
        <Link href="/" className="brand">
          Fashion Market
        </Link>
        <nav className="nav-links">
          <Link href="/">Shop</Link>
          <Link href="/cart">
            Cart
            {count > 0 ? <span className="badge">{count}</span> : null}
          </Link>
          <Link href="/checkout">Checkout</Link>
          <Link href="/admin">Admin</Link>
        </nav>
      </div>
    </header>
  );
}

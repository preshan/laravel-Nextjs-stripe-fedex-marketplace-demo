"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import type { ReactNode } from "react";

const links = [
  { href: "/admin", label: "Orders" },
  { href: "/admin/customers", label: "Customers" },
  { href: "/admin/settlements", label: "Settlements" },
];

export function AdminShell({ children }: { children: ReactNode }) {
  const pathname = usePathname();

  return (
    <div className="container" style={{ padding: "2rem 0 3rem" }}>
      <h1>Admin panel</h1>
      <p className="muted">
        Orders, Stripe customer payloads, FedEx labels, and multi-currency settlement.
      </p>
      <nav className="admin-nav">
        {links.map((link) => (
          <Link
            key={link.href}
            href={link.href}
            className={pathname === link.href ? "active" : undefined}
          >
            {link.label}
          </Link>
        ))}
      </nav>
      {children}
    </div>
  );
}

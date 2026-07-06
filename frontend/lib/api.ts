import type { Order, Product, ShippingOption } from "./types";

function apiBaseUrl() {
  if (typeof window === "undefined") {
    return (
      process.env.INTERNAL_API_URL ||
      process.env.NEXT_PUBLIC_API_URL ||
      "http://localhost:8088/api"
    );
  }

  return process.env.NEXT_PUBLIC_API_URL || "http://localhost:8088/api";
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${apiBaseUrl()}${path}`, {
    ...init,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(init?.headers || {}),
    },
    cache: "no-store",
  });

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    const message =
      payload.message ||
      payload.errors?.[Object.keys(payload.errors || {})[0]]?.[0] ||
      `Request failed (${response.status})`;
    throw new Error(message);
  }

  return payload as T;
}

export function getProducts(params?: { q?: string; category?: string }) {
  const query = new URLSearchParams();
  if (params?.q) query.set("q", params.q);
  if (params?.category) query.set("category", params.category);
  const suffix = query.toString() ? `?${query}` : "";
  return request<{ data: Product[] }>(`/products${suffix}`);
}

export function getProduct(slug: string) {
  return request<{ data: Product }>(`/products/${slug}`);
}

export function quoteShipping(body: {
  address: Record<string, string>;
  items: Array<{ product_id: number; quantity: number }>;
}) {
  return request<{
    data: {
      mode: string;
      source: string;
      fallback_reason: string | null;
      zone: string;
      currency: string;
      weight_oz: number;
      options: ShippingOption[];
    };
  }>("/shipping/quote", {
    method: "POST",
    body: JSON.stringify(body),
  });
}

export function createCheckout(body: {
  customer: { name: string; email: string; phone?: string };
  shipping_address: Record<string, string>;
  shipping_service?: string;
  items: Array<{ product_id: number; quantity: number }>;
}) {
  return request<{
    data: {
      order: Order;
      checkout: { mode: string; checkout_url: string; session_id: string };
      order_access_url?: string;
      access_token?: string;
    };
  }>("/checkout", {
    method: "POST",
    body: JSON.stringify(body),
  });
}

export function getOrder(orderNumber: string, accessToken?: string) {
  const query = accessToken
    ? `?access_token=${encodeURIComponent(accessToken)}`
    : "";
  return request<{ data: Order }>(`/orders/${orderNumber}${query}`);
}

export function completeDemoOrder(orderNumber: string) {
  return request<{ data: Order }>(`/orders/${orderNumber}/complete-demo`, {
    method: "POST",
  });
}

export function confirmCheckout(sessionId: string, orderNumber?: string) {
  return request<{ data: Order }>("/checkout/confirm", {
    method: "POST",
    body: JSON.stringify({
      session_id: sessionId,
      order: orderNumber,
    }),
  });
}

export function adminLogin(email: string, password: string) {
  return request<{
    data: { token: string; admin: { email: string; name: string } };
  }>("/admin/login", {
    method: "POST",
    body: JSON.stringify({ email, password }),
  });
}

function adminHeaders(token: string) {
  return { Authorization: `Bearer ${token}` };
}

export function adminOrders(token: string) {
  return request<{ data: Order[] }>("/admin/orders", {
    headers: adminHeaders(token),
  });
}

export function adminOrder(token: string, id: number | string) {
  return request<{ data: Order }>(`/admin/orders/${id}`, {
    headers: adminHeaders(token),
  });
}

export function adminCreateLabel(token: string, id: number | string, force = false) {
  return request<{
    data: {
      id: number;
      tracking_number: string;
      label_url: string;
      label_format: string;
      label_source?: string;
      label_source_label?: string;
      is_demo: boolean;
      service: string;
    };
  }>(`/admin/orders/${id}/label${force ? "?force=1" : ""}`, {
    method: "POST",
    headers: adminHeaders(token),
  });
}

export function adminCustomers(token: string) {
  return request<{
    data: Array<{
      id: number;
      email: string;
      name: string | null;
      phone: string | null;
      stripe_customer_id: string | null;
      stripe_payload: Record<string, unknown> | null;
      orders_count: number;
    }>;
  }>("/admin/customers", {
    headers: adminHeaders(token),
  });
}

export function adminSettlements(token: string) {
  return request<{
    data: {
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
  }>("/admin/settlements", {
    headers: adminHeaders(token),
  });
}

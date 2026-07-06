export type Product = {
  id: number;
  name: string;
  slug: string;
  designer: string | null;
  category: string | null;
  description: string | null;
  image_url: string | null;
  price_cents: number;
  price: number;
  currency: string;
  weight_oz: number;
  stock: number;
  formatted_price: string;
};

export type CartItem = {
  product: Product;
  quantity: number;
};

export type ShippingOption = {
  service: string;
  service_code: string;
  amount_cents: number;
  amount: number;
  formatted: string;
  eta_days: string;
};

export type Order = {
  id: number;
  order_number: string;
  status: string;
  payment_status: string;
  currency: string;
  subtotal_cents: number;
  shipping_cents: number;
  total_cents: number;
  subtotal: number;
  shipping: number;
  total: number;
  formatted_total: string;
  settlement: {
    currency: string;
    rate: number;
    total_cents: number;
    total: number;
    formatted: string;
  };
  shipping_address: {
    name: string | null;
    email: string | null;
    phone: string | null;
    line1: string | null;
    line2: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    country: string | null;
  };
  shipping_service: string | null;
  shipping_zone: string | null;
  package_weight_oz: number;
  paid_at: string | null;
  created_at: string | null;
  customer?: {
    id: number;
    email: string;
    name: string | null;
    phone: string | null;
    stripe_customer_id: string | null;
    stripe_payload: Record<string, unknown> | null;
  } | null;
  items?: Array<{
    id: number;
    product_id: number | null;
    product_name: string;
    designer: string | null;
    unit_price_cents: number;
    quantity: number;
    line_total_cents: number;
    currency: string;
  }>;
  shipping_label?: {
    id: number;
    carrier: string;
    service: string | null;
    tracking_number: string | null;
    label_url: string;
    label_format?: string;
    label_source?: string;
    label_source_label?: string;
    postage_cents: number;
    is_demo: boolean;
    printed_at: string | null;
  } | null;
};

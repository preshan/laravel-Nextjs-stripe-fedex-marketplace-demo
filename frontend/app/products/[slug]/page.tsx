"use client";

import { useEffect, useState } from "react";
import { useParams } from "next/navigation";
import { getProduct } from "@/lib/api";
import { useCart } from "@/lib/cart";
import type { Product } from "@/lib/types";

export default function ProductPage() {
  const params = useParams<{ slug: string }>();
  const { add } = useCart();
  const [product, setProduct] = useState<Product | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    getProduct(params.slug)
      .then((res) => setProduct(res.data))
      .catch((e) => setError(e.message));
  }, [params.slug]);

  if (error) {
    return (
      <div className="container" style={{ padding: "2rem 0" }}>
        <div className="alert">{error}</div>
      </div>
    );
  }

  if (!product) {
    return (
      <div className="container" style={{ padding: "2rem 0" }}>
        <p className="muted">Loading design...</p>
      </div>
    );
  }

  return (
    <div className="container layout-2">
      <div className="card">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={product.image_url || ""} alt={product.name} />
      </div>
      <div className="panel stack">
        <div>
          <p className="muted" style={{ margin: 0 }}>
            {product.designer} · {product.category}
          </p>
          <h1 style={{ marginTop: "0.4rem" }}>{product.name}</h1>
          <p className="price" style={{ fontSize: "1.4rem" }}>
            {product.formatted_price}
          </p>
        </div>
        <p className="muted">{product.description}</p>
        <button className="btn" type="button" onClick={() => add(product)}>
          Add to cart
        </button>
      </div>
    </div>
  );
}

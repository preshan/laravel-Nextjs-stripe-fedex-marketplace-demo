"use client";

import Link from "next/link";
import type { Product } from "@/lib/types";
import { useCart } from "@/lib/cart";

export function ProductCard({ product }: { product: Product }) {
  const { add } = useCart();

  return (
    <article className="card">
      <Link href={`/products/${product.slug}`}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={product.image_url || "/placeholder.jpg"} alt={product.name} />
      </Link>
      <div className="card-body stack">
        <div>
          <p className="muted" style={{ margin: 0, fontFamily: "system-ui" }}>
            {product.designer}
          </p>
          <h3>
            <Link href={`/products/${product.slug}`}>{product.name}</Link>
          </h3>
          <p className="price">{product.formatted_price}</p>
        </div>
        <button className="btn" type="button" onClick={() => add(product)}>
          Add to cart
        </button>
      </div>
    </article>
  );
}

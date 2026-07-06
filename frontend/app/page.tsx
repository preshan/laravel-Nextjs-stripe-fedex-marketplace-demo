import { ProductCard } from "@/components/ProductCard";
import { getProducts } from "@/lib/api";
import type { Product } from "@/lib/types";

export default async function HomePage() {
  let products: Product[] = [];
  let error = "";

  try {
    const response = await getProducts();
    products = response.data;
  } catch (e) {
    error = e instanceof Error ? e.message : "Unable to load products";
  }

  return (
    <div className="container">
      <section className="hero">
        <div>
          <p className="muted" style={{ letterSpacing: "0.18em", textTransform: "uppercase" }}>
            Global fashion connections
          </p>
          <h1>
            Your style,
            <br />
            Your designer
          </h1>
          <p>
            Discover verified Afro-fashion creatives, customize pieces, and checkout with
            secure Stripe payments plus FedEx shipping quotes by country and region.
          </p>
          <div style={{ display: "flex", gap: "0.75rem", marginTop: "1.5rem" }}>
            <a className="btn" href="#collection">
              Explore collection
            </a>
            <a className="btn secondary" href="/admin">
              Admin panel
            </a>
          </div>
        </div>
        <div className="panel">
          <h3>How it works</h3>
          <ol className="muted" style={{ lineHeight: 1.7, paddingLeft: "1.1rem" }}>
            <li>Discover designer pieces</li>
            <li>Add to cart and enter ship-to address</li>
            <li>FedEx rates calculated by country/region</li>
            <li>Pay with Stripe; webhook marks order paid</li>
            <li>Admin prints packaging label</li>
          </ol>
        </div>
      </section>

      <div className="section-title" id="collection">
        <div>
          <p className="muted" style={{ margin: 0 }}>
            Featured designs
          </p>
          <h2 style={{ margin: "0.2rem 0 0" }}>Shop the marketplace</h2>
        </div>
      </div>

      {error ? <div className="alert">{error}</div> : null}

      <div className="grid">
        {products.map((product) => (
          <ProductCard key={product.id} product={product} />
        ))}
      </div>
    </div>
  );
}

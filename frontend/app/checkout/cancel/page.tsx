import Link from "next/link";

export default function CheckoutCancelPage() {
  return (
    <div className="container" style={{ padding: "2rem 0" }}>
      <div className="panel stack">
        <h1>Checkout canceled</h1>
        <p className="muted">No payment was captured. You can return to your cart and try again.</p>
        <Link className="btn" href="/cart">
          Back to cart
        </Link>
      </div>
    </div>
  );
}

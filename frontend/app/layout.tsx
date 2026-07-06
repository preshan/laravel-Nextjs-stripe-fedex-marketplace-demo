import type { Metadata } from "next";
import { CartProvider } from "@/lib/cart";
import { Header } from "@/components/Header";
import "./globals.css";

export const metadata: Metadata = {
  title: "Fashion Marketplace Demo",
  description:
    "Full-stack fashion marketplace demo with Stripe payments, FedEx shipping, and admin settlements.",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body>
        <CartProvider>
          <Header />
          <main>{children}</main>
        </CartProvider>
      </body>
    </html>
  );
}

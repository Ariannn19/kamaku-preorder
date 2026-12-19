import type { Metadata } from "next";
import { Playfair_Display, Plus_Jakarta_Sans } from "next/font/google";
import { SiteFooter } from "@/components/layout/site-footer";
import { SiteHeader } from "@/components/layout/site-header";
import "./globals.css";

const plusJakartaSans = Plus_Jakarta_Sans({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-plus-jakarta-sans",
});

const playfairDisplay = Playfair_Display({
  subsets: ["latin"],
  weight: ["500", "600", "700"],
  variable: "--font-playfair-display",
});

export const metadata: Metadata = {
  title: "KamaKu | Katalog Batik Pre-Order",
  description: "Katalog batik pre-order KamaKu. Lihat produk pilihan dan jadwal PO.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html
      lang="id"
      className={`${plusJakartaSans.variable} ${playfairDisplay.variable} bg-kanvas antialiased`}
    >
      <body className="flex min-h-screen flex-col bg-kanvas font-sans text-tinta antialiased">
        <a
          href="#konten"
          className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-shibori focus:px-4 focus:py-3 focus:text-white"
        >
          Lewati ke konten
        </a>

        <SiteHeader />

        <main
          id="konten"
          className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8"
        >
          {children}
        </main>

        <SiteFooter />
      </body>
    </html>
  );
}
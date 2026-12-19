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
  description:
    "Katalog batik shibori pre-order KamaKu dari Bandung. Lihat koleksi pilihan, edisi event, dan jadwal PO.",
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

        <main id="konten" className="flex-1">
          {children}
        </main>

        <SiteFooter />
      </body>
    </html>
  );
}
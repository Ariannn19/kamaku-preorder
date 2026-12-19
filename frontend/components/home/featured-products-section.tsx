"use client";

import { ProductCard } from "@/components/home/product-card";
import { buttonVariants } from "@/components/ui/button";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { laravelPath } from "@/lib/home";
import type { HomeProduct } from "@/types/home";

interface FeaturedProductsSectionProps {
  products: HomeProduct[];
}

function ProductGrid({
  items,
  emptyMessage,
}: {
  items: HomeProduct[];
  emptyMessage: string;
}) {
  if (items.length === 0) {
    return (
      <div className="border border-garis bg-white p-10">
        <p className="font-serif text-xl text-tinta">{emptyMessage}</p>
        <p className="mt-1 max-w-prose text-sm text-badan">
          Jelajahi katalog lengkap untuk melihat seluruh koleksi dan jadwal PO.
        </p>
        <a
          href={laravelPath("/products")}
          className={buttonVariants({ variant: "outline", className: "mt-5" })}
        >
          Buka Katalog Lengkap
        </a>
      </div>
    );
  }

  return (
    <div className="grid grid-cols-2 items-start gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-6 lg:[&>*:nth-child(even)]:mt-12">
      {items.map((product) => (
        <ProductCard key={product.id} product={product} />
      ))}
    </div>
  );
}

export function FeaturedProductsSection({
  products,
}: FeaturedProductsSectionProps) {
  const openProducts = products.filter((p) => p.po_status === "open");
  const eventProducts = products.filter((p) => !p.is_general);
  const generalProducts = products.filter((p) => p.is_general);

  return (
    <Tabs defaultValue="all" className="w-full gap-0">
      <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div>
          <h2
            id="judul-produk-pilihan"
            className="font-serif text-4xl font-medium text-tinta sm:text-5xl"
          >
            Koleksi PO
          </h2>
          <span aria-hidden="true" className="mt-4 block h-0.5 w-14 bg-shibori" />
        </div>

        <TabsList variant="line" aria-label="Saring koleksi">
          <TabsTrigger value="all">
            Semua <span className="tabular-nums">({products.length})</span>
          </TabsTrigger>
          <TabsTrigger value="open">
            PO Open <span className="tabular-nums">({openProducts.length})</span>
          </TabsTrigger>
          <TabsTrigger value="event">
            Event <span className="tabular-nums">({eventProducts.length})</span>
          </TabsTrigger>
          <TabsTrigger value="general">
            General{" "}
            <span className="tabular-nums">({generalProducts.length})</span>
          </TabsTrigger>
        </TabsList>
      </div>

      <TabsContent value="all" className="mt-10">
        <ProductGrid
          items={products}
          emptyMessage="Belum ada produk pilihan."
        />
      </TabsContent>

      <TabsContent value="open" className="mt-10">
        <ProductGrid
          items={openProducts}
          emptyMessage="Belum ada produk dengan status PO Open saat ini."
        />
      </TabsContent>

      <TabsContent value="event" className="mt-10">
        <ProductGrid
          items={eventProducts}
          emptyMessage="Belum ada produk edisi event saat ini."
        />
      </TabsContent>

      <TabsContent value="general" className="mt-10">
        <ProductGrid
          items={generalProducts}
          emptyMessage="Belum ada produk koleksi general saat ini."
        />
      </TabsContent>

      <div className="mt-12 border-t border-garis pt-8">
        <a
          href={laravelPath("/products")}
          className={buttonVariants({ variant: "outline", size: "lg" })}
        >
          Buka Katalog Lengkap
        </a>
      </div>
    </Tabs>
  );
}

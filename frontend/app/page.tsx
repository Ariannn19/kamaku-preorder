import { Suspense } from "react";
import { HeroBanner } from "@/components/home/hero-banner";
import { ProductCard } from "@/components/home/product-card";
import { getHomeData, laravelPath } from "@/lib/home";

function HomeSkeleton() {
  return (
    <div aria-busy="true" aria-label="Memuat halaman utama">
      <div className="border border-garis bg-white">
        <div className="h-72 w-full animate-pulse bg-shibori-muda md:h-96" />
        <div className="border-t border-garis p-6 md:grid md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:gap-10 md:p-8">
          <div className="h-10 w-40 animate-pulse bg-shibori-muda" />
          <div className="mt-5 space-y-3 md:mt-0">
            <div className="h-4 w-full animate-pulse bg-shibori-muda" />
            <div className="h-4 w-4/5 animate-pulse bg-shibori-muda" />
            <div className="h-11 w-44 animate-pulse bg-shibori-muda" />
          </div>
        </div>
      </div>

      <section className="mt-12">
        <div className="h-8 w-44 animate-pulse bg-shibori-muda" />
        <div className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          {[0, 1, 2, 3].map((item) => (
            <div key={item} className="border border-garis bg-white">
              <div className="aspect-[3/4] w-full animate-pulse bg-shibori-muda" />
              <div className="space-y-3 p-3 sm:p-4">
                <div className="h-5 w-24 animate-pulse bg-shibori-muda" />
                <div className="h-6 w-3/4 animate-pulse bg-shibori-muda" />
                <div className="h-4 w-1/2 animate-pulse bg-shibori-muda" />
                <div className="h-11 w-full animate-pulse bg-shibori-muda" />
              </div>
            </div>
          ))}
        </div>
      </section>
    </div>
  );
}

async function HomeContent() {
  const { data, error } = await getHomeData();
  const activeBanner = data?.banners?.[0] ?? null;
  const featuredProducts = data?.featured_products ?? [];

  return (
    <>
      <HeroBanner banner={activeBanner}>
        <a
          href={laravelPath("/products")}
          className="inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white underline-offset-4 hover:bg-shibori-tua hover:underline active:bg-tinta"
        >
          Lihat Katalog Produk
        </a>
      </HeroBanner>

      <section aria-labelledby="produk-pilihan" className="mt-12">
        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
          <div>
            <h2
              id="produk-pilihan"
              className="font-serif text-2xl font-semibold text-tinta"
            >
              Produk Pilihan
            </h2>
            <span aria-hidden="true" className="mt-3 block h-0.5 w-12 bg-shibori" />
          </div>
          <a
            href={laravelPath("/products")}
            className="inline-flex min-h-11 items-center text-sm font-medium text-tinta underline underline-offset-4 hover:text-shibori"
          >
            Semua produk
          </a>
        </div>

        {error ? (
          <div
            role="alert"
            className="mt-6 border border-red-800 bg-red-50 p-6 text-red-950"
          >
            <p className="text-base font-medium">Gagal memuat produk pilihan.</p>
            <p className="mt-1 max-w-prose text-sm">{error}</p>
          </div>
        ) : featuredProducts.length > 0 ? (
          <div className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
            {featuredProducts.map((product) => (
              <ProductCard key={product.id} product={product} />
            ))}
          </div>
        ) : (
          <div className="mt-6 border border-garis bg-white p-6">
            <p className="text-base font-medium text-tinta">
              Belum ada produk pilihan.
            </p>
            <p className="mt-1 max-w-prose text-sm text-badan">
              Produk akan tampil di sini setelah dipilih untuk ditampilkan.
              Sementara itu, seluruh produk bisa dilihat di katalog.
            </p>
            <a
              href={laravelPath("/products")}
              className="mt-4 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta"
            >
              Buka Katalog
            </a>
          </div>
        )}
      </section>
    </>
  );
}

export default function HomePage() {
  return (
    <Suspense fallback={<HomeSkeleton />}>
      <HomeContent />
    </Suspense>
  );
}
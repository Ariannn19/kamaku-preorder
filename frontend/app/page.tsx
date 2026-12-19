import { Suspense } from "react";
import { CampaignCarousel } from "@/components/home/campaign-carousel";
import {
  BrandStatement,
  CategoryStrip,
  PoFlowSection,
} from "@/components/home/editorial-sections";
import { FeaturedProductsSection } from "@/components/home/featured-products-section";
import { HeroBanner } from "@/components/home/hero-banner";
import { Skeleton } from "@/components/ui/skeleton";
import { getHomeData } from "@/lib/home";

function HomeSkeleton() {
  return (
    <div aria-busy="true" aria-label="Memuat halaman utama">
      <div className="bg-shibori-tua py-6 sm:py-8">
        <div className="mx-auto w-full max-w-5xl px-4 sm:px-6">
          <Skeleton className="h-[340px] w-full rounded-none bg-white/10" />
        </div>
      </div>

      <div className="bg-white">
        <div className="mx-auto grid w-full max-w-7xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-20">
          <div className="lg:col-span-7">
            <Skeleton className="h-16 w-4/5 rounded-none bg-shibori-muda sm:h-24" />
            <Skeleton className="mt-4 h-16 w-3/5 rounded-none bg-shibori-muda sm:h-24" />
            <Skeleton className="mt-8 h-5 w-full max-w-md rounded-none bg-shibori-muda" />
            <Skeleton className="mt-2 h-5 w-2/3 rounded-none bg-shibori-muda" />
            <div className="mt-8 flex gap-3">
              <Skeleton className="h-12 w-44 rounded-none bg-shibori-muda" />
              <Skeleton className="h-12 w-36 rounded-none bg-shibori-muda" />
            </div>
          </div>
          <div className="lg:col-span-5">
            <Skeleton className="aspect-[4/5] w-full rounded-none bg-shibori-muda" />
          </div>
        </div>
      </div>

      <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <Skeleton className="h-12 w-64 rounded-none bg-shibori-muda" />

        <div className="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          {[0, 1, 2, 3].map((item) => (
            <div key={item} className="space-y-3 border border-garis bg-white p-4">
              <Skeleton className="aspect-[3/4] w-full rounded-none bg-shibori-muda" />
              <Skeleton className="h-4 w-24 rounded-none bg-shibori-muda" />
              <Skeleton className="h-6 w-3/4 rounded-none bg-shibori-muda" />
              <Skeleton className="h-4 w-1/2 rounded-none bg-shibori-muda" />
              <Skeleton className="h-11 w-full rounded-none bg-shibori-muda" />
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}

async function HomeContent() {
  const { data, error } = await getHomeData();
  const banners = data?.banners ?? [];
  const featuredProducts = data?.featured_products ?? [];

  return (
    <>
      <CampaignCarousel banners={banners} />
      <HeroBanner products={featuredProducts} />
      <CategoryStrip products={featuredProducts} />

      <section
        id="produk-pilihan"
        aria-labelledby="judul-produk-pilihan"
        className="mx-auto w-full max-w-7xl scroll-mt-28 px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
      >
        {error ? (
          <>
            <h2
              id="judul-produk-pilihan"
              className="font-serif text-4xl font-medium text-tinta sm:text-5xl"
            >
              Koleksi PO
            </h2>
            <div
              role="alert"
              className="mt-8 border border-red-800 bg-red-50 p-6 text-red-950"
            >
              <p className="text-base font-medium">
                Gagal memuat produk pilihan.
              </p>
              <p className="mt-1 max-w-prose text-sm">{error}</p>
            </div>
          </>
        ) : (
          <FeaturedProductsSection products={featuredProducts} />
        )}
      </section>

      <PoFlowSection />
      <BrandStatement />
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
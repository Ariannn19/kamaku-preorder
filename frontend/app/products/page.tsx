import Link from "next/link";
import { Suspense } from "react";
import { ProductCard } from "@/components/home/product-card";
import { CatalogFilters } from "@/components/products/catalog-filters";
import { buttonVariants } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { formatRentangTanggal } from "@/lib/home";
import { getProductsData } from "@/lib/products";
import { cn } from "@/lib/utils";
import type { CatalogQuery } from "@/types/products";

interface ProductsPageProps {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}

function readParam(
  params: Record<string, string | string[] | undefined>,
  key: string
): string {
  const value = params[key];
  return typeof value === "string" ? value.trim() : "";
}

function buildPageHref(query: CatalogQuery, targetPage: number): string {
  const params = new URLSearchParams();
  if (query.tipe) {
    params.set("tipe", query.tipe);
  }
  if (query.event) {
    params.set("event", query.event);
  }
  if (query.kategori) {
    params.set("kategori", query.kategori);
  }
  if (query.urutkan && query.urutkan !== "terbaru") {
    params.set("urutkan", query.urutkan);
  }
  if (targetPage > 1) {
    params.set("page", String(targetPage));
  }
  const qs = params.toString();
  return qs ? `/products?${qs}` : "/products";
}

function getVisiblePages(current: number, last: number): Array<number | "gap"> {
  if (last <= 7) {
    return Array.from({ length: last }, (_, idx) => idx + 1);
  }

  const pages = new Set<number>([1, last, current, current - 1, current + 1]);
  const sorted = Array.from(pages)
    .filter((p) => p >= 1 && p <= last)
    .sort((a, b) => a - b);

  const result: Array<number | "gap"> = [];
  for (let i = 0; i < sorted.length; i++) {
    if (i > 0 && sorted[i] - sorted[i - 1] > 1) {
      result.push("gap");
    }
    result.push(sorted[i]);
  }
  return result;
}

function CatalogSkeleton() {
  return (
    <div aria-busy="true" aria-label="Memuat katalog produk">
      <div className="border-b border-garis bg-white">
        <div className="mx-auto w-full max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
          <Skeleton className="h-4 w-32 rounded-none bg-shibori-muda" />
          <Skeleton className="mt-4 h-12 w-72 rounded-none bg-shibori-muda sm:h-14" />
          <Skeleton className="mt-5 h-5 w-full max-w-lg rounded-none bg-shibori-muda" />
        </div>
      </div>

      <div className="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <Skeleton className="h-11 w-96 max-w-full rounded-none bg-shibori-muda" />
        <Skeleton className="mt-6 h-24 w-full rounded-none bg-shibori-muda" />

        <div className="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
          {[0, 1, 2, 3, 4, 5, 6, 7].map((item) => (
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

async function ProductsContent({ searchParams }: ProductsPageProps) {
  const raw = await searchParams;
  const tipe = readParam(raw, "tipe");
  const event = readParam(raw, "event");
  const kategori = readParam(raw, "kategori");
  const urutkan = readParam(raw, "urutkan");
  const pageRaw = Number(readParam(raw, "page"));
  const page = Number.isInteger(pageRaw) && pageRaw > 0 ? pageRaw : 1;

  const query: CatalogQuery = { tipe, event, kategori, urutkan, page };
  const { data, error } = await getProductsData(query);

  const tipeAktif = data?.filters.tipe_aktif ?? "";
  const selectedEvent = data?.filters.selected_event ?? null;
  const products = data?.data ?? [];
  const meta = data?.meta ?? null;

  const judul = selectedEvent
    ? selectedEvent.nama_event
    : tipeAktif === "event"
      ? "Edisi Event"
      : tipeAktif === "general"
        ? "Koleksi General"
        : "Katalog PO";

  const deskripsi =
    selectedEvent?.deskripsi ??
    "Seluruh koleksi batik shibori KamaKu yang aktif. Tanggal buka, tutup PO, hingga estimasi produksi tertera pada setiap kartu produk.";

  const rentangEvent = selectedEvent
    ? formatRentangTanggal(
        selectedEvent.tanggal_mulai,
        selectedEvent.tanggal_berakhir
      )
    : null;

  const totalText =
    meta && meta.total > 0 && meta.from !== null && meta.to !== null
      ? `Menampilkan ${meta.from}-${meta.to} dari ${meta.total} produk`
      : "0 produk ditemukan";

  const filterKey = `${tipeAktif}|${event}|${kategori}|${urutkan}`;

  return (
    <>
      <section aria-labelledby="judul-katalog" className="border-b border-garis bg-white">
        <div className="mx-auto grid w-full max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:items-end lg:px-8 lg:py-16">
          <div className={selectedEvent?.banner_url ? "lg:col-span-7" : "lg:col-span-9"}>
            <nav aria-label="Breadcrumb" className="text-sm text-badan">
              <Link href="/" className="hover:text-shibori hover:underline underline-offset-4">
                Home
              </Link>
              <span aria-hidden="true" className="mx-2 text-garis">
                /
              </span>
              <span className="text-tinta">Katalog</span>
            </nav>

            <h1
              id="judul-katalog"
              className="mt-4 font-serif text-4xl leading-tight font-medium tracking-tight text-tinta sm:text-5xl lg:text-6xl"
            >
              {judul}
            </h1>
            <span aria-hidden="true" className="mt-4 block h-0.5 w-14 bg-shibori" />
            <p className="mt-5 max-w-2xl text-base leading-relaxed text-badan">
              {deskripsi}
            </p>

            {(rentangEvent || selectedEvent?.lokasi_booth_ots) && (
              <dl className="mt-6 grid max-w-xl gap-4 border-t border-garis pt-5 sm:grid-cols-2">
                {rentangEvent && (
                  <div>
                    <dt className="text-sm text-badan">Tanggal Event</dt>
                    <dd className="mt-0.5 font-medium text-tinta">{rentangEvent}</dd>
                  </div>
                )}
                {selectedEvent?.lokasi_booth_ots && (
                  <div>
                    <dt className="text-sm text-badan">Lokasi Booth OTS</dt>
                    <dd className="mt-0.5 font-medium text-tinta">
                      {selectedEvent.lokasi_booth_ots}
                    </dd>
                  </div>
                )}
              </dl>
            )}
          </div>

          {selectedEvent?.banner_url && (
            <div className="lg:col-span-5">
              <div className="aspect-[16/10] w-full overflow-hidden border border-garis bg-shibori-muda">
                <img
                  src={selectedEvent.banner_url}
                  alt={`Banner ${selectedEvent.nama_event}`}
                  width={960}
                  height={600}
                  fetchPriority="high"
                  decoding="async"
                  className="h-full w-full object-cover"
                />
              </div>
            </div>
          )}
        </div>
      </section>

      <section
        aria-label="Daftar dan penyaringan produk"
        className="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14"
      >
        {error ? (
          <div
            role="alert"
            className="border border-red-800 bg-red-50 p-6 text-red-950"
          >
            <p className="text-base font-medium">Gagal memuat katalog produk.</p>
            <p className="mt-1 max-w-prose text-sm">{error}</p>
          </div>
        ) : (
          <>
            <CatalogFilters
              key={filterKey}
              tipeAktif={tipeAktif}
              eventValue={event}
              kategoriValue={kategori}
              urutkanValue={urutkan}
              totalText={totalText}
              categories={data?.filters.categories ?? []}
              events={data?.filters.events ?? []}
            />

            <div className="mt-10">
              {products.length === 0 ? (
                <div className="border border-garis bg-white p-10">
                  <h2 className="font-serif text-2xl font-medium text-tinta">
                    Produk tidak ditemukan
                  </h2>
                  <p className="mt-2 max-w-prose text-sm text-badan">
                    Tidak ada produk aktif yang cocok dengan kombinasi filter
                    saat ini. Coba ubah kategori, event, atau tampilkan semua
                    katalog.
                  </p>
                  <Link
                    href="/products"
                    className={buttonVariants({
                      variant: "outline",
                      className: "mt-6",
                    })}
                  >
                    Tampilkan Semua Katalog
                  </Link>
                </div>
              ) : (
                <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
                  {products.map((product) => (
                    <ProductCard key={product.id} product={product} />
                  ))}
                </div>
              )}
            </div>

            {meta && meta.last_page > 1 && (
              <nav
                aria-label="Navigasi halaman katalog"
                className="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-garis pt-8"
              >
                <p className="text-sm tabular-nums text-badan">
                  Halaman {meta.current_page} dari {meta.last_page}
                </p>

                <div className="flex flex-wrap items-center gap-1.5">
                  {meta.current_page > 1 && (
                    <Link
                      href={buildPageHref(query, meta.current_page - 1)}
                      className={buttonVariants({ variant: "outline", size: "sm" })}
                    >
                      Sebelumnya
                    </Link>
                  )}

                  {getVisiblePages(meta.current_page, meta.last_page).map(
                    (item, idx) =>
                      item === "gap" ? (
                        <span
                          key={`gap-${idx}`}
                          aria-hidden="true"
                          className="px-2 text-sm text-badan"
                        >
                          ...
                        </span>
                      ) : (
                        <Link
                          key={item}
                          href={buildPageHref(query, item)}
                          aria-current={
                            item === meta.current_page ? "page" : undefined
                          }
                          className={cn(
                            buttonVariants({
                              variant:
                                item === meta.current_page
                                  ? "default"
                                  : "outline",
                              size: "sm",
                            }),
                            "tabular-nums"
                          )}
                        >
                          {item}
                        </Link>
                      )
                  )}

                  {meta.current_page < meta.last_page && (
                    <Link
                      href={buildPageHref(query, meta.current_page + 1)}
                      className={buttonVariants({ variant: "outline", size: "sm" })}
                    >
                      Berikutnya
                    </Link>
                  )}
                </div>
              </nav>
            )}
          </>
        )}
      </section>
    </>
  );
}

export default function ProductsPage({ searchParams }: ProductsPageProps) {
  return (
    <Suspense fallback={<CatalogSkeleton />}>
      <ProductsContent searchParams={searchParams} />
    </Suspense>
  );
}
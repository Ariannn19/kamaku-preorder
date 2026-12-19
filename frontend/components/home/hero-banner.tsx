import Link from "next/link";
import { buttonVariants } from "@/components/ui/button";
import {
  getHargaInfo,
  getJadwalText,
  STATUS_BADGE_CLASS,
  STATUS_LABEL,
} from "@/components/home/product-meta";
import { formatRentangTanggal, laravelPath } from "@/lib/home";
import { cn } from "@/lib/utils";
import type { HomeBanner, HomeProduct } from "@/types/home";

interface HeroBannerProps {
  banner?: HomeBanner | null;
  products?: HomeProduct[];
}

const DESKRIPSI_BRAND =
  "Setiap busana KamaKu dibuat secara terukur melalui sistem pre-order. Jadwal buka, tutup PO, hingga estimasi produksi tertera transparan di tiap produk.";

export function HeroBanner({ banner = null, products = [] }: HeroBannerProps) {
  const open = products.filter((p) => p.po_status === "open");
  const spotlight = open[0] ?? products[0] ?? null;
  const jumlahEvent = new Set(
    products.flatMap((p) => (p.event ? [p.event.id] : []))
  ).size;

  const src = banner?.banner_url ?? spotlight?.foto_produk_url ?? null;
  const altFoto = banner
    ? `Banner ${banner.nama_event}`
    : spotlight
      ? spotlight.nama_produk
      : "Koleksi KamaKu";

  const deskripsi = banner?.deskripsi ?? DESKRIPSI_BRAND;
  const lokasi = banner?.lokasi_booth_ots ?? null;
  const tanggal = banner
    ? formatRentangTanggal(banner.tanggal_mulai, banner.tanggal_berakhir)
    : null;

  const stats = [
    { nilai: open.length, label: "Produk PO Open" },
    { nilai: jumlahEvent, label: "Edisi event" },
    { nilai: products.length, label: "Produk pilihan" },
  ];

  const harga = spotlight ? getHargaInfo(spotlight) : null;
  const jadwal = spotlight ? getJadwalText(spotlight) : null;

  return (
    <section aria-labelledby="hero-title" className="bg-white">
      <div className="mx-auto grid w-full max-w-7xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-20">
        <div className="flex flex-col lg:col-span-7 lg:justify-between">
          <div>
            <h1
              id="hero-title"
              className="font-serif text-5xl leading-[1.04] font-medium tracking-tight text-tinta sm:text-6xl lg:text-7xl xl:text-8xl"
            >
              {banner ? (
                banner.nama_event
              ) : (
                <>
                  <span className="block">Shibori,</span>
                  <span className="block">dipesan lebih dulu.</span>
                </>
              )}
            </h1>

            {(tanggal || lokasi) && (
              <dl className="mt-8 grid gap-4 sm:grid-cols-2">
                {tanggal && (
                  <div>
                    <dt className="text-sm text-badan">Tanggal</dt>
                    <dd className="mt-0.5 font-medium text-tinta">{tanggal}</dd>
                  </div>
                )}
                {lokasi && (
                  <div>
                    <dt className="text-sm text-badan">Lokasi booth OTS</dt>
                    <dd className="mt-0.5 font-medium text-tinta">{lokasi}</dd>
                  </div>
                )}
              </dl>
            )}

            <p className="mt-8 max-w-md text-base leading-relaxed text-badan">
              {deskripsi}
            </p>

            <div className="mt-8 flex flex-wrap gap-3">
              <Link href="/products" className={buttonVariants({ size: "lg" })}>
                Lihat Katalog PO
              </Link>
              <Link
                href="/products?tipe=event"
                className={buttonVariants({ variant: "outline", size: "lg" })}
              >
                Edisi Event
              </Link>
            </div>
          </div>

          {products.length > 0 && (
            <dl className="mt-12 grid max-w-lg grid-cols-3 gap-6 border-t border-garis pt-6 lg:mt-16">
              {stats.map((stat) => (
                <div key={stat.label} className="flex flex-col-reverse">
                  <dt className="mt-1 text-sm text-badan">{stat.label}</dt>
                  <dd className="font-serif text-4xl font-medium tabular-nums text-tinta">
                    {stat.nilai}
                  </dd>
                </div>
              ))}
            </dl>
          )}
        </div>

        <div className="relative lg:col-span-5">
          <div className="sudut-potong aspect-[4/5] w-full overflow-hidden bg-shibori-muda">
            {src ? (
              <img
                src={src}
                alt={altFoto}
                width={960}
                height={1200}
                fetchPriority="high"
                decoding="async"
                className="h-full w-full object-cover"
              />
            ) : (
              <div
                role="img"
                aria-label="Foto koleksi belum tersedia"
                className="bg-shibori-pattern flex h-full w-full items-start p-6"
              >
                <span className="text-sm text-badan">Foto segera hadir</span>
              </div>
            )}
          </div>

          {spotlight && (
            <article
              aria-label={`Produk unggulan: ${spotlight.nama_produk}`}
              className="absolute right-4 bottom-4 left-4 border border-garis bg-white p-4 sm:right-auto sm:w-72 lg:-left-12"
            >
              <span
                className={cn(
                  "inline-block border px-2 py-0.5 text-xs font-semibold",
                  STATUS_BADGE_CLASS[spotlight.po_status]
                )}
              >
                {STATUS_LABEL[spotlight.po_status]}
              </span>
              <p className="mt-2 font-serif text-lg leading-snug font-medium text-tinta">
                {spotlight.nama_produk}
              </p>
              {harga?.teks && (
                <p className="mt-1 text-sm font-semibold tabular-nums text-tinta">
                  {harga.teks}
                </p>
              )}
              {jadwal && <p className="text-sm text-badan">{jadwal}</p>}
              {spotlight.po_status === "open" ? (
                <a
                  href={laravelPath(`/products/${spotlight.id}`)}
                  className={cn(buttonVariants({ size: "sm" }), "mt-3 w-full")}
                >
                  Lihat dan Pesan
                </a>
              ) : (
                <Link
                  href="/products"
                  className={cn(buttonVariants({ size: "sm" }), "mt-3 w-full")}
                >
                  Lihat Katalog
                </Link>
              )}
            </article>
          )}
        </div>
      </div>
    </section>
  );
}
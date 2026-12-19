import { formatRentangTanggal } from "@/lib/home";
import type { HomeBanner } from "@/types/home";

interface HeroBannerProps {
  banner?: HomeBanner | null;
  image?: string | null;
  alt?: string;
  heading?: string;
  description?: string;
  children?: React.ReactNode;
}

export function HeroBanner({
  banner = null,
  image = null,
  alt = "Foto brand KamaKu",
  heading = "KamaKu",
  description = "Produk KamaKu dijual lewat sistem pre-order. Tanggal buka dan tutup PO serta estimasi produksi tertera pada setiap produk.",
  children,
}: HeroBannerProps) {
  const src = banner ? banner.banner_url : image;
  const judul = banner ? banner.nama_event : heading;
  const isi = banner ? banner.deskripsi : description;
  const teksAlt = banner ? `Banner ${banner.nama_event}` : alt;
  const lokasi = banner ? banner.lokasi_booth_ots : null;
  const tanggal = banner
    ? formatRentangTanggal(banner.tanggal_mulai, banner.tanggal_berakhir)
    : null;

  return (
    <section aria-labelledby="hero-title" className="border border-garis bg-white">
      {src ? (
        <img
          src={src}
          alt={teksAlt}
          width={1680}
          height={720}
          fetchPriority="high"
          decoding="async"
          className="h-72 w-full object-cover md:h-96"
        />
      ) : (
        <div
          role="img"
          aria-label="Banner belum tersedia"
          className="flex h-72 w-full items-center justify-center bg-shibori-muda text-sm text-badan md:h-96"
        >
          Banner belum tersedia
        </div>
      )}

      <div className="border-t border-garis p-6 md:grid md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:gap-10 md:p-8">
        <div>
          <h1
            id="hero-title"
            className="font-serif text-3xl font-semibold leading-tight text-tinta md:text-4xl"
          >
            {judul}
          </h1>
          <span aria-hidden="true" className="mt-4 block h-0.5 w-14 bg-shibori" />
        </div>

        <div className="mt-5 md:mt-0">
          {(tanggal || lokasi) && (
            <dl className="mb-5 grid gap-4 sm:grid-cols-2">
              {tanggal && (
                <div>
                  <dt className="text-sm text-badan">Tanggal</dt>
                  <dd className="mt-0.5 text-base font-medium text-tinta">
                    {tanggal}
                  </dd>
                </div>
              )}
              {lokasi && (
                <div>
                  <dt className="text-sm text-badan">Lokasi booth OTS</dt>
                  <dd className="mt-0.5 text-base font-medium text-tinta">
                    {lokasi}
                  </dd>
                </div>
              )}
            </dl>
          )}

          {isi && (
            <p className="max-w-prose text-base leading-relaxed text-badan">
              {isi}
            </p>
          )}

          {children && <div className="mt-6">{children}</div>}
        </div>
      </div>
    </section>
  );
}
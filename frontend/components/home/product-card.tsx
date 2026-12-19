import { formatRupiah, formatTanggalId, laravelPath } from "@/lib/home";
import type { HomeProduct, PoStatus } from "@/types/home";

const STATUS_LABEL: Record<PoStatus, string> = {
  coming_soon: "PO Coming Soon",
  open: "PO Open",
  closed: "PO Closed",
};

const STATUS_BADGE_CLASS: Record<PoStatus, string> = {
  coming_soon: "border border-shibori bg-white text-shibori",
  open: "border border-shibori bg-shibori text-white",
  closed: "border border-garis bg-shibori-muda text-badan",
};

function getJadwalText(product: HomeProduct): string | null {
  if (product.po_status === "coming_soon" && product.tanggal_buka_efektif) {
    const formatted = formatTanggalId(product.tanggal_buka_efektif);
    return formatted ? `PO buka ${formatted}` : null;
  }

  if (product.po_status === "open" && product.tanggal_tutup_efektif) {
    const formatted = formatTanggalId(product.tanggal_tutup_efektif);
    return formatted ? `PO tutup ${formatted}` : null;
  }

  if (product.po_status === "closed" && product.tanggal_tutup_efektif) {
    const formatted = formatTanggalId(product.tanggal_tutup_efektif);
    return formatted ? `PO ditutup ${formatted}` : null;
  }

  return null;
}

interface ProductCardProps {
  product: HomeProduct;
}

export function ProductCard({ product }: ProductCardProps) {
  const status = product.po_status;
  const label = STATUS_LABEL[status] ?? "PO Closed";
  const kelasBadge =
    STATUS_BADGE_CLASS[status] ?? "border border-garis bg-shibori-muda text-badan";

  const minPrice = product.min_price;
  const maxPrice = product.max_price ?? minPrice;
  const hasValidPrice = minPrice !== null && minPrice > 0;
  const isSinglePrice = hasValidPrice && minPrice === maxPrice;
  const teksHarga =
    hasValidPrice && maxPrice !== null
      ? isSinglePrice
        ? formatRupiah(minPrice)
        : `${formatRupiah(minPrice)} - ${formatRupiah(maxPrice)}`
      : null;

  const originalPrice = product.min_price_original;
  const hasPromoStrike =
    hasValidPrice && originalPrice !== null && originalPrice > minPrice;

  const jadwal = getJadwalText(product);
  const nonaktif = status === "closed" || status === "coming_soon";
  const teksTombol =
    status === "coming_soon" ? "PO Belum Dibuka" : "PO Sudah Ditutup";

  return (
    <article className="flex h-full flex-col border border-garis bg-white">
      {product.foto_produk_url ? (
        <img
          src={product.foto_produk_url}
          alt={product.nama_produk}
          width={600}
          height={800}
          loading="lazy"
          decoding="async"
          className="aspect-[3/4] w-full object-cover"
        />
      ) : (
        <div
          role="img"
          aria-label="Foto produk belum tersedia"
          className="flex aspect-[3/4] w-full items-center justify-center bg-shibori-muda px-4 text-center text-sm text-badan"
        >
          Foto produk belum tersedia
        </div>
      )}

      <div className="flex flex-1 flex-col gap-2 p-3 sm:p-4">
        <div className="flex flex-wrap items-center gap-1.5">
          <p className={`w-fit px-2 py-0.5 text-xs font-medium ${kelasBadge}`}>
            {label}
          </p>

          {product.event ? (
            <span className="max-w-full truncate border border-shibori bg-shibori-muda px-2 py-0.5 text-xs font-medium text-shibori">
              {product.event.nama_event}
            </span>
          ) : (
            <span className="border border-garis bg-white px-2 py-0.5 text-xs text-badan">
              General
            </span>
          )}

          {product.has_promo && (
            <span className="border border-red-800 bg-red-50 px-2 py-0.5 text-xs font-medium text-red-950">
              Promo
            </span>
          )}
        </div>

        <h3 className="font-serif text-lg font-semibold leading-snug text-tinta">
          {product.nama_produk}
        </h3>

        {teksHarga ? (
          <div className="space-y-0.5">
            <p className="text-sm font-medium tabular-nums text-tinta">
              {teksHarga}
            </p>

            {hasPromoStrike && isSinglePrice && (
              <p className="text-xs tabular-nums text-badan line-through">
                {formatRupiah(originalPrice)}
              </p>
            )}

            {hasPromoStrike && !isSinglePrice && (
              <p className="text-xs tabular-nums text-badan">
                <span className="line-through">
                  {formatRupiah(originalPrice)}
                </span>
                <span className="font-medium text-red-950">
                  {" "}
                  &rarr; {formatRupiah(minPrice)}
                </span>
              </p>
            )}
          </div>
        ) : (
          <p className="text-sm font-medium text-badan">Harga belum tersedia</p>
        )}

        {jadwal && <p className="text-sm text-badan">{jadwal}</p>}

        <div className="mt-auto pt-3">
          {nonaktif ? (
            <button
              type="button"
              disabled
              className="flex min-h-11 w-full items-center justify-center border border-garis bg-shibori-muda px-4 text-sm font-medium text-badan"
            >
              {teksTombol}
            </button>
          ) : (
            <a
              href={laravelPath(`/products/${product.id}`)}
              className="flex min-h-11 w-full items-center justify-center bg-shibori px-4 text-center text-sm font-medium text-white underline-offset-4 hover:bg-shibori-tua hover:underline active:bg-tinta"
            >
              Lihat Detail dan Pesan
            </a>
          )}
        </div>
      </div>
    </article>
  );
}
import { Button, buttonVariants } from "@/components/ui/button";
import {
  getHargaInfo,
  getJadwalText,
  STATUS_BADGE_CLASS,
  STATUS_LABEL,
} from "@/components/home/product-meta";
import { laravelPath } from "@/lib/home";
import { cn } from "@/lib/utils";
import type { HomeProduct } from "@/types/home";

interface ProductCardProps {
  product: HomeProduct;
}

export function ProductCard({ product }: ProductCardProps) {
  const status = product.po_status;
  const label = STATUS_LABEL[status] ?? "PO Closed";
  const badgeClass =
    STATUS_BADGE_CLASS[status] ?? "border-garis bg-shibori-muda text-badan";

  const { teks, coret } = getHargaInfo(product);
  const jadwal = getJadwalText(product);
  const nonaktif = status === "closed" || status === "coming_soon";
  const teksTombol =
    status === "coming_soon" ? "PO Belum Dibuka" : "PO Sudah Ditutup";

  return (
    <article className="flex h-full flex-col border border-garis bg-white">
      <div className="relative aspect-[3/4] w-full overflow-hidden bg-shibori-muda">
        {product.foto_produk_url ? (
          <img
            src={product.foto_produk_url}
            alt={product.nama_produk}
            width={600}
            height={800}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover"
          />
        ) : (
          <div
            role="img"
            aria-label={`Foto ${product.nama_produk} belum tersedia`}
            className="bg-shibori-pattern flex h-full w-full items-end p-4"
          >
            <span className="text-sm text-badan">Foto segera hadir</span>
          </div>
        )}

        <div className="absolute left-3 top-3 flex flex-wrap gap-1.5">
          <span
            className={cn(
              "border px-2 py-0.5 text-xs font-semibold",
              badgeClass
            )}
          >
            {label}
          </span>
          {product.has_promo && (
            <span className="border border-red-800 bg-red-800 px-2 py-0.5 text-xs font-semibold text-white">
              Promo
            </span>
          )}
        </div>
      </div>

      <div className="flex flex-1 flex-col gap-2 p-4">
        <p className="truncate text-sm text-badan">
          {product.event ? product.event.nama_event : "Koleksi General"}
        </p>

        <h3 className="font-serif text-lg leading-snug font-medium text-tinta">
          {product.nama_produk}
        </h3>

        {teks ? (
          <div>
            <p className="text-sm font-semibold tabular-nums text-tinta">
              {teks}
            </p>
            {coret && (
              <p className="text-sm tabular-nums text-badan">
                <span className="sr-only">Harga normal </span>
                <s>{coret}</s>
              </p>
            )}
          </div>
        ) : (
          <p className="text-sm text-badan">Harga belum tersedia</p>
        )}

        {jadwal && <p className="text-sm text-badan">{jadwal}</p>}

        <div className="mt-auto pt-3">
          {nonaktif ? (
            <Button type="button" variant="secondary" disabled className="w-full">
              {teksTombol}
            </Button>
          ) : (
            <a
              href={laravelPath(`/products/${product.id}`)}
              className={cn(buttonVariants(), "w-full")}
            >
              Lihat dan Pesan
            </a>
          )}
        </div>
      </div>
    </article>
  );
}

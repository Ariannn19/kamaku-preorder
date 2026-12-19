import { formatRupiah, formatTanggalId } from "@/lib/home";
import type { HomeProduct, PoStatus } from "@/types/home";

export const STATUS_LABEL: Record<PoStatus, string> = {
  coming_soon: "Coming Soon",
  open: "PO Open",
  closed: "PO Closed",
};

export const STATUS_BADGE_CLASS: Record<PoStatus, string> = {
  coming_soon: "border-shibori bg-white text-shibori",
  open: "border-shibori bg-shibori text-white",
  closed: "border-garis bg-shibori-muda text-badan",
};

export function getJadwalText(product: HomeProduct): string | null {
  if (product.po_status === "coming_soon" && product.tanggal_buka_efektif) {
    const formatted = formatTanggalId(product.tanggal_buka_efektif);
    return formatted ? `Buka ${formatted}` : null;
  }

  if (product.po_status === "open" && product.tanggal_tutup_efektif) {
    const formatted = formatTanggalId(product.tanggal_tutup_efektif);
    return formatted ? `Tutup ${formatted}` : null;
  }

  if (product.po_status === "closed" && product.tanggal_tutup_efektif) {
    const formatted = formatTanggalId(product.tanggal_tutup_efektif);
    return formatted ? `Ditutup ${formatted}` : null;
  }

  return null;
}

export interface HargaInfo {
  teks: string | null;
  coret: string | null;
}

export function getHargaInfo(product: HomeProduct): HargaInfo {
  const min = product.min_price;
  const max = product.max_price ?? min;

  if (min === null || min <= 0 || max === null) {
    return { teks: null, coret: null };
  }

  const teks =
    min === max
      ? formatRupiah(min)
      : `${formatRupiah(min)} - ${formatRupiah(max)}`;

  const asli = product.min_price_original;
  const coret = asli !== null && asli > min ? formatRupiah(asli) : null;

  return { teks, coret };
}

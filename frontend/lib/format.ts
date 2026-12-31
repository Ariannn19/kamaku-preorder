const rupiahFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

export function formatRupiah(value: number): string {
  return rupiahFormatter.format(value);
}

export function formatDateTime(iso: string | null): string {
  if (!iso) return "-";
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(date);
}

export function formatDateOnly(ymd: string | null): string {
  if (!ymd) return "-";
  const date = new Date(`${ymd}T00:00:00`);
  if (Number.isNaN(date.getTime())) return ymd;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

// Diselaraskan dengan config/midtrans.php & ReportQueryService::FALLBACK_PAYMENT_METHOD_LABELS
const PAYMENT_METHOD_LABELS: Record<string, string> = {
  qris: "QRIS",
  bank_transfer: "Transfer VA",
  "bank_transfer:bca": "BCA Virtual Account",
  "bank_transfer:bni": "BNI Virtual Account",
  "bank_transfer:bri": "BRI Virtual Account",
  "bank_transfer:permata": "Permata Virtual Account",
  "bank_transfer:cimb": "CIMB Niaga Virtual Account",
  "bank_transfer:mandiri": "Mandiri Virtual Account",
  echannel: "Mandiri Bill Payment",
  gopay: "GoPay",
  shopeepay: "ShopeePay",
  cstore: "Gerai Retail",
  "cstore:alfamart": "Alfamart",
  "cstore:indomaret": "Indomaret",
  credit_card: "Kartu Kredit",
};

function toTitleWords(value: string): string {
  return value
    .split("_")
    .filter(Boolean)
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(" ");
}

// Merapikan format metode pembayaran backend "tipe:kanal" (contoh: "bank_transfer:bca" -> "BCA Virtual Account")
export function formatPaymentMethodLabel(
  label: string | null | undefined
): string {
  const raw = label?.trim() ?? "";
  if (!raw || raw === "-") return "-";

  const normalized = raw
    .toLowerCase()
    .replace(/\s*:\s*/g, ":")
    .replace(/\s+/g, "_");

  const mapped = PAYMENT_METHOD_LABELS[normalized];
  if (mapped) return mapped;

  const colonIdx = normalized.indexOf(":");
  if (colonIdx === -1) {
    return toTitleWords(normalized);
  }

  const type = normalized.slice(0, colonIdx);
  const channel = normalized.slice(colonIdx + 1);

  if (!type && !channel) return "-";
  if (!channel) return PAYMENT_METHOD_LABELS[type] ?? toTitleWords(type);
  if (!type) return PAYMENT_METHOD_LABELS[channel] ?? toTitleWords(channel);

  if (type === "bank_transfer") {
    const bankName =
      channel.length <= 4 ? channel.toUpperCase() : toTitleWords(channel);
    return `${bankName} Virtual Account`;
  }

  if (type === "echannel") {
    return "Mandiri Bill Payment";
  }

  if (type === "cstore") {
    return PAYMENT_METHOD_LABELS[channel] ?? toTitleWords(channel);
  }

  const typeLabel = PAYMENT_METHOD_LABELS[type] ?? toTitleWords(type);
  const channelLabel = PAYMENT_METHOD_LABELS[channel] ?? toTitleWords(channel);

  return `${typeLabel} (${channelLabel})`;
}
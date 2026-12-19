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

// Merapikan format Midtrans seperti "Bank Transfer:bca" -> "Transfer VA BCA"
export function formatPaymentMethodLabel(label: string): string {
  if (!label || label === "-") return "-";
  const lower = label.toLowerCase();
  if (lower.startsWith("bank transfer:")) {
    const bank = label.split(":")[1]?.trim().toUpperCase();
    return bank ? `VA ${bank}` : "Transfer VA";
  }
  return label;
}
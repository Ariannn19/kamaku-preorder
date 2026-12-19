import type { HomeApiResponse } from "@/types/home";

const DEFAULT_LARAVEL_URL = "http://127.0.0.1:8000";

export const LARAVEL_URL = (
  process.env.NEXT_PUBLIC_LARAVEL_URL ?? DEFAULT_LARAVEL_URL
).replace(/\/$/, "");

const LARAVEL_API_URL = (
  process.env.LARAVEL_API_URL ?? LARAVEL_URL
).replace(/\/$/, "");

export function laravelPath(path: string): string {
  const normalized = path.startsWith("/") ? path : `/${path}`;
  return `${LARAVEL_URL}${normalized}`;
}

export async function getHomeData(): Promise<{
  data: HomeApiResponse | null;
  error: string | null;
}> {
  const endpoint = `${LARAVEL_API_URL}/api/v1/home`;

  try {
    const response = await fetch(endpoint, {
      cache: "no-store",
      headers: {
        Accept: "application/json",
      },
    });

    if (!response.ok) {
      return {
        data: null,
        error: `Gagal memuat data homepage (HTTP ${response.status}).`,
      };
    }

    const data = (await response.json()) as HomeApiResponse;
    return { data, error: null };
  } catch {
    return {
      data: null,
      error: `Tidak bisa terhubung ke API Laravel (${endpoint}). Pastikan php artisan serve sedang berjalan.`,
    };
  }
}

export function formatRupiah(value: number): string {
  return `Rp ${new Intl.NumberFormat("id-ID").format(value)}`;
}

const dateFormatter = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "long",
  year: "numeric",
  timeZone: "Asia/Jakarta",
});

const dateKeyFormatter = new Intl.DateTimeFormat("en-CA", {
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
  timeZone: "Asia/Jakarta",
});

export function formatTanggalId(isoDate: string): string {
  const date = new Date(isoDate);
  if (Number.isNaN(date.getTime())) {
    return "";
  }
  return dateFormatter.format(date);
}

export function formatRentangTanggal(
  mulai: string | null,
  selesai: string | null
): string | null {
  if (!mulai) {
    return null;
  }

  const startDate = new Date(mulai);
  if (Number.isNaN(startDate.getTime())) {
    return null;
  }

  if (selesai) {
    const endDate = new Date(selesai);
    if (
      !Number.isNaN(endDate.getTime()) &&
      dateKeyFormatter.format(startDate) !== dateKeyFormatter.format(endDate)
    ) {
      return `${dateFormatter.format(startDate)} sampai ${dateFormatter.format(endDate)}`;
    }
  }

  return dateFormatter.format(startDate);
}
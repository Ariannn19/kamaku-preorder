import { laravelPath } from "@/lib/home";
import type { CatalogQuery, ProductsResponse } from "@/types/products";

export async function getProductsData(
  query: CatalogQuery
): Promise<{ data: ProductsResponse | null; error: string | null }> {
  const endpoint = laravelPath("/api/v1/products");
  const url = new URL(endpoint);

  if (query.tipe) {
    url.searchParams.set("tipe", query.tipe);
  }
  if (query.event) {
    url.searchParams.set("event", query.event);
  }
  if (query.kategori) {
    url.searchParams.set("kategori", query.kategori);
  }
  if (query.urutkan) {
    url.searchParams.set("urutkan", query.urutkan);
  }
  if (query.page && query.page > 1) {
    url.searchParams.set("page", String(query.page));
  }

  try {
    const response = await fetch(url.toString(), { cache: "no-store" });

    if (!response.ok) {
      return {
        data: null,
        error: `API Laravel merespons dengan status ${response.status}.`,
      };
    }

    const payload = (await response.json()) as ProductsResponse;
    return { data: payload, error: null };
  } catch {
    return {
      data: null,
      error: `Tidak bisa terhubung ke API Laravel (${endpoint}). Pastikan php artisan serve sedang berjalan.`,
    };
  }
}
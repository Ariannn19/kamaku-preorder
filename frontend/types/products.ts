import type { HomeBanner, HomeProduct } from "@/types/home";

export interface CatalogCategory {
  id: number;
  nama_kategori: string;
  slug: string;
}

export interface CatalogEvent {
  id: number;
  nama_event: string;
  tanggal_mulai: string | null;
  tanggal_berakhir: string | null;
  is_active: boolean;
}

export interface CatalogMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface CatalogQuery {
  tipe?: string;
  event?: string;
  kategori?: string;
  urutkan?: string;
  page?: number;
}

export interface ProductsResponse {
  data: HomeProduct[];
  meta: CatalogMeta;
  filters: {
    tipe_aktif: "" | "event" | "general";
    selected_event: HomeBanner | null;
    categories: CatalogCategory[];
    events: CatalogEvent[];
  };
}
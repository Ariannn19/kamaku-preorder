export type PoStatus = "coming_soon" | "open" | "closed";

export interface HomeBanner {
  id: number;
  nama_event: string;
  deskripsi: string | null;
  banner_url: string | null;
  lokasi_booth_ots: string | null;
  tanggal_mulai: string | null;
  tanggal_berakhir: string | null;
  is_active: boolean;
  is_ots_available: boolean;
}

export interface HomeProductEvent {
  id: number;
  nama_event: string;
  lokasi_booth_ots: string | null;
  tanggal_mulai: string | null;
  tanggal_berakhir: string | null;
  is_ots_available: boolean;
}

export interface HomeProductCategory {
  id: number;
  nama_kategori: string;
  slug: string;
}

export interface HomeProduct {
  id: number;
  nama_produk: string;
  tagline: string | null;
  estimasi_produksi: string | null;
  foto_produk_url: string | null;
  is_general: boolean;
  po_status: PoStatus;
  is_ots_available: boolean;
  tanggal_buka_efektif: string | null;
  tanggal_tutup_efektif: string | null;
  min_price: number | null;
  max_price: number | null;
  min_price_original: number | null;
  has_promo: boolean;
  has_available_stock: boolean;
  event: HomeProductEvent | null;
  categories: HomeProductCategory[];
}

export interface HomeApiResponse {
  banners: HomeBanner[];
  featured_products: HomeProduct[];
}
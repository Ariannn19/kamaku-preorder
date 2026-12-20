import Link from "next/link";
import { buttonVariants } from "@/components/ui/button";
import type { HomeProduct } from "@/types/home";

const PO_STEPS = [
  {
    number: "01",
    title: "Pilih Karya dan Varian",
    description:
      "Tentukan motif, ukuran, dan spesifikasi pada produk yang sedang berstatus PO Open sebelum kuota terpenuhi.",
  },
  {
    number: "02",
    title: "Diproduksi di Workshop",
    description:
      "Setiap helai batik shibori dikerjakan dengan ketelitian tangan di workshop KamaKu, Bandung sesuai estimasi produksi.",
  },
  {
    number: "03",
    title: "Kirim atau Ambil OTS",
    description:
      "Pesanan dikirim lewat kurir pilihan ke alamat Anda, atau dapat diambil langsung di booth OTS untuk edisi event.",
  },
];

export function CategoryStrip({ products }: { products: HomeProduct[] }) {
  const kategori = new Map<string, string>();
  for (const product of products) {
    for (const item of product.categories) {
      if (!kategori.has(item.slug)) {
        kategori.set(item.slug, item.nama_kategori);
      }
    }
  }

  if (kategori.size === 0) {
    return null;
  }

  return (
    <nav aria-label="Kategori produk" className="bg-shibori-tua">
      <ul className="mx-auto flex w-full max-w-7xl flex-wrap items-center gap-x-8 gap-y-1 px-4 py-2 sm:px-6 lg:px-8">
        {Array.from(kategori.entries()).map(([slug, nama]) => (
          <li key={slug}>
            <Link
              href={`/products?kategori=${encodeURIComponent(slug)}`}
              className="inline-flex min-h-11 items-center text-base text-white underline-offset-4 hover:underline focus-visible:outline-white"
            >
              {nama}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}

export function PoFlowSection() {
  return (
    <section
      id="alur-po"
      aria-labelledby="judul-alur-po"
      className="scroll-mt-28 border-t border-garis bg-white"
    >
      <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
        <div className="max-w-2xl">
          <h2
            id="judul-alur-po"
            className="font-serif text-4xl font-medium text-tinta sm:text-5xl"
          >
            Dibuat Terukur, Tanpa Produksi Berlebih
          </h2>
          <span aria-hidden="true" className="mt-4 block h-0.5 w-14 bg-shibori" />
          <p className="mt-6 text-base leading-relaxed text-badan">
            Sistem pre-order menjaga kualitas setiap potongan kain dan
            memastikan setiap pesanan dibuat khusus untuk pemakainya.
          </p>
        </div>

        <ol className="mt-14 grid gap-10 md:grid-cols-3 md:gap-0">
          {PO_STEPS.map((step) => (
            <li
              key={step.number}
              className="md:border-l md:border-garis md:pl-8 md:first:border-l-0 md:first:pl-0"
            >
              <span className="font-serif text-5xl font-medium tabular-nums text-shibori">
                {step.number}
              </span>
              <h3 className="mt-4 font-serif text-xl font-medium text-tinta">
                {step.title}
              </h3>
              <p className="mt-2 max-w-xs text-base leading-relaxed text-badan">
                {step.description}
              </p>
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}

export function BrandStatement() {
  return (
    <section
      id="tentang-kamaku"
      aria-labelledby="judul-brand"
      className="scroll-mt-28 bg-shibori-tua text-white"
    >
      <div className="mx-auto grid w-full max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-12 lg:gap-16 lg:px-8 lg:py-28">
        <h2
          id="judul-brand"
          className="font-serif text-4xl leading-[1.12] font-medium sm:text-5xl lg:col-span-8 lg:text-6xl"
        >
          Kain tradisional, bahan ramah lingkungan, dikerjakan bersama.
        </h2>

        <div className="flex flex-col justify-end gap-8 lg:col-span-4">
          <p className="text-base leading-relaxed text-shibori-muda">
            KamaKu didirikan pada 2021 oleh Ratri Werdiningsih Kalungsari,
            desainer berlatar Desain Interior dan Fashion Bisnis. Kain dan
            busananya dikerjakan bersama pengrajin lokal serta penyandang
            disabilitas, termasuk Down Syndrome.
          </p>
          <Link
            href="/tentang-kami"
            className="self-start text-sm font-medium text-white underline underline-offset-4 hover:text-shibori-muda focus-visible:outline-white"
          >
            Baca profil & program pelatihan ABK →
          </Link>
          <div className="flex flex-wrap gap-3">
            <Link
              href="/products"
              className={buttonVariants({ variant: "inverse", size: "lg" })}
            >
              Lihat Katalog PO
            </Link>
            <Link
              href="/products?tipe=event"
              className={buttonVariants({
                variant: "inverseOutline",
                size: "lg",
              })}
            >
              Edisi Event
            </Link>
          </div>
        </div>
      </div>
    </section>
  );
}
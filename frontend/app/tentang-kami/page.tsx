import type { Metadata } from "next";
import Link from "next/link";
import { ArrowRight, MapPin, MessageCircle } from "lucide-react";
import { buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export const metadata: Metadata = {
  title: "Tentang Kami & Pelatihan ABK | KamaKu",
  description:
    "Mengenal perjalanan KamaKu Bandung, filosofi batik shibori ramah lingkungan, dan program pelatihan inklusif bersama anak berkebutuhan khusus.",
};

interface BrandPillar {
  number: string;
  title: string;
  description: string;
}

interface DocumentationPhoto {
  id: string;
  label: string;
  caption: string;
  imageUrl: string | null;
  alt: string;
}

const BRAND_PILLARS: BrandPillar[] = [
  {
    number: "01",
    title: "Material Ramah Lingkungan",
    description:
      "Alat dan bahan dipilih secara sadar agar aman digunakan, nyaman dikenakan, dan lebih bertanggung jawab terhadap lingkungan.",
  },
  {
    number: "02",
    title: "Produksi Terukur (Pre-Order)",
    description:
      "Setiap koleksi dibuat terbatas sesuai jadwal PO di workshop Bandung untuk menjaga ketelitian tangan dan menghindari produksi berlebih.",
  },
  {
    number: "03",
    title: "Pemberdayaan Inklusif",
    description:
      "Sebagian kain dan busana dikerjakan bersama pengrajin lokal serta penyandang disabilitas, termasuk Down Syndrome.",
  },
];

// Isi imageUrl dengan path lokal setelah foto disimpan di frontend/public/images/
const PROFIL_MEDIA = {
  imageUrl: null as string | null,
  // Contoh setelah tersedia: "/images/tentang-kami/profil-kamaku.jpg"
  alt: "Aktivitas produksi batik shibori di workshop KamaKu Bandung",
  placeholderLabel: "Foto profil workshop segera hadir",
};

// Setelah foto dari kamaku.id/pelatihan/ diunduh ke frontend/public/images/pelatihan/,
// isi imageUrl masing-masing item dengan path lokalnya.
const PELATIHAN_PHOTOS: DocumentationPhoto[] = [
  {
    id: "pelatihan-1",
    label: "Dokumentasi 01",
    caption: "Peserta berfoto bersama hasil kain shibori biru",
    // Contoh: "/images/pelatihan/pelatihan-1.jpg"
    imageUrl: null,
    alt: "Peserta pelatihan KamaKu berfoto bersama sambil memegang kain shibori biru",
  },
  {
    id: "pelatihan-2",
    label: "Dokumentasi 02",
    caption: "Proses memperlihatkan rangkaian hasil celup shibori",
    // Contoh: "/images/pelatihan/pelatihan-2.jpg"
    imageUrl: null,
    alt: "Anak-anak dan pendamping pelatihan membentangkan kain batik shibori hasil karya bersama",
  },
  {
    id: "pelatihan-3",
    label: "Dokumentasi 03",
    caption: "Kegiatan luar ruang bersama anak-anak dan pendamping",
    // Contoh: "/images/pelatihan/pelatihan-3.jpg"
    imageUrl: null,
    alt: "Foto bersama peserta pelatihan inklusif KamaKu beserta hasil karya kain shibori",
  },
];

const PELATIHAN_HIGHLIGHTS = [
  {
    title: "Ramah Anak & Berbagai Usia",
    description:
      "Menggunakan alat dan material ramah lingkungan sehingga nyaman dan aman untuk peserta anak-anak dari berbagai usia.",
  },
  {
    title: "Keterampilan & Pengetahuan Praktis",
    description:
      "Dirancang agar peserta memperoleh ilmu bermanfaat sekaligus mengasah keterampilan melalui praktik langsung.",
  },
  {
    title: "Terbuka bagi Penyandang Disabilitas",
    description:
      "Menghadirkan lingkungan belajar yang inklusif dan mendukung perkembangan setiap peserta tanpa terkecuali.",
  },
];

export default function TentangKamiPage() {
  const whatsapp = process.env.NEXT_PUBLIC_KAMAKU_WHATSAPP?.trim() || null;
  const whatsappHref = whatsapp
    ? `https://wa.me/${whatsapp.replace(/\D+/g, "")}?text=${encodeURIComponent(
        "Halo KamaKu, saya ingin mengetahui informasi lebih lanjut tentang program pelatihan batik shibori."
      )}`
    : null;
  const mapsHref = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(
    "Jl. Riau No. 114, Bandung"
  )}`;

  return (
    <main className="bg-white">
      {/* Hero Banner */}
      <section
        aria-labelledby="judul-tentang-kami"
        className="bg-shibori-tua text-white"
      >
        <div className="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
          <nav aria-label="Breadcrumb" className="text-xs text-shibori-muda">
            <ol className="flex items-center gap-2">
              <li>
                <Link
                  href="/"
                  className="underline-offset-4 hover:text-white hover:underline focus-visible:outline-white"
                >
                  Home
                </Link>
              </li>
              <li aria-hidden="true">/</li>
              <li aria-current="page" className="text-white">
                Tentang Kami
              </li>
            </ol>
          </nav>

          <div className="mt-6 max-w-3xl">
            <span className="inline-block border border-white/30 px-2.5 py-1 text-xs font-medium text-shibori-muda">
              a chance of empowerment
            </span>
            <h1
              id="judul-tentang-kami"
              className="mt-4 font-serif text-4xl leading-tight font-medium text-white sm:text-5xl lg:text-6xl"
            >
              Tentang KamaKu
            </h1>
            <p className="mt-4 max-w-2xl text-base leading-relaxed text-shibori-muda">
              Batik shibori kontemporer dari Bandung yang memadukan bahan ramah
              lingkungan, produksi terukur pre-order, dan kolaborasi inklusif
              sejak 2021.
            </p>
          </div>

          <div className="mt-8 flex flex-wrap gap-3">
            <a
              href="#pelatihan-abk"
              className={buttonVariants({ variant: "inverse", size: "lg" })}
            >
              <span>Lihat Pelatihan ABK</span>
              <ArrowRight className="size-4" />
            </a>
            <Link
              href="/products"
              className={buttonVariants({
                variant: "inverseOutline",
                size: "lg",
              })}
            >
              Lihat Katalog PO
            </Link>
          </div>
        </div>
      </section>

      {/* Section 1: Profil KamaKu */}
      <section
        id="profil"
        aria-labelledby="judul-profil-kamaku"
        className="scroll-mt-32 bg-white sm:scroll-mt-28"
      >
        <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
          <div className="grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-16">
            <div className="lg:col-span-6">
              <p className="text-xs font-medium tracking-wider text-shibori uppercase">
                Profil KamaKu
              </p>
              <h2
                id="judul-profil-kamaku"
                className="mt-3 font-serif text-3xl leading-tight font-medium text-tinta sm:text-4xl lg:text-5xl"
              >
                Kain tradisional, bahan ramah lingkungan, dikerjakan bersama.
              </h2>
              <span
                aria-hidden="true"
                className="mt-4 block h-0.5 w-14 bg-shibori"
              />

              <div className="mt-6 space-y-4 text-base leading-relaxed text-badan">
                <p>
                  KamaKu didirikan pada tahun 2021 di Bandung oleh{" "}
                  <strong className="font-medium text-tinta">
                    Ratri Werdiningsih Kalungsari
                  </strong>
                  , seorang desainer berlatar belakang Desain Interior dan
                  Fashion Bisnis.
                </p>
                <p>
                  Setiap koleksi shibori dihadirkan dalam siluet harian maupun
                  edisi khusus event dengan sistem pre-order, sehingga kualitas
                  tiap helai kain terjaga tanpa menumpuk stok berlebih. Lebih
                  dari sekadar busana, sebagian kain dan karya KamaKu dikerjakan
                  bersama pengrajin lokal serta penyandang disabilitas, termasuk
                  teman-teman Down Syndrome.
                </p>
              </div>

              <div className="mt-8 flex flex-wrap items-center gap-4 border-t border-garis pt-6 text-sm text-badan">
                <div className="flex items-start gap-2">
                  <MapPin
                    className="mt-0.5 size-4 shrink-0 text-shibori"
                    aria-hidden="true"
                  />
                  <div>
                    <p className="font-medium text-tinta">Workshop Bandung</p>
                    <p>Jl. Riau No. 114, Bandung</p>
                  </div>
                </div>
                <a
                  href={mapsHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex min-h-11 items-center text-sm font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua"
                >
                  Buka di Google Maps
                </a>
              </div>
            </div>

            <div className="lg:col-span-6">
              <div className="aspect-[4/3] w-full overflow-hidden border border-garis bg-shibori-muda">
                {PROFIL_MEDIA.imageUrl ? (
                  <img
                    src={PROFIL_MEDIA.imageUrl}
                    alt={PROFIL_MEDIA.alt}
                    width={960}
                    height={720}
                    className="h-full w-full object-cover"
                  />
                ) : (
                  <div
                    role="img"
                    aria-label={`${PROFIL_MEDIA.alt} belum tersedia`}
                    className="bg-shibori-pattern flex h-full w-full items-end p-5"
                  >
                    <span className="border border-garis bg-white/95 px-3 py-1.5 text-xs text-badan">
                      {PROFIL_MEDIA.placeholderLabel}
                    </span>
                  </div>
                )}
              </div>
            </div>
          </div>

          {/* 3 Pilar KamaKu */}
          <ol className="mt-16 grid gap-10 border-t border-garis pt-14 md:grid-cols-3 md:gap-0">
            {BRAND_PILLARS.map((pillar) => (
              <li
                key={pillar.number}
                className="md:border-l md:border-garis md:pl-8 md:first:border-l-0 md:first:pl-0"
              >
                <span className="font-serif text-4xl font-medium tabular-nums text-shibori">
                  {pillar.number}
                </span>
                <h3 className="mt-3 font-serif text-xl font-medium text-tinta">
                  {pillar.title}
                </h3>
                <p className="mt-2 text-sm leading-relaxed text-badan">
                  {pillar.description}
                </p>
              </li>
            ))}
          </ol>
        </div>
      </section>

      {/* Section 2: Kampanye Pelatihan ABK */}
      <section
        id="pelatihan-abk"
        aria-labelledby="judul-pelatihan-abk"
        className="scroll-mt-32 border-t border-garis bg-shibori-muda/25 sm:scroll-mt-28"
      >
        <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
          <div className="max-w-3xl">
            <span className="inline-block border border-shibori/30 bg-white px-2.5 py-1 text-xs font-medium text-shibori-tua">
              Kampanye Inklusif
            </span>
            <h2
              id="judul-pelatihan-abk"
              className="mt-4 font-serif text-3xl leading-tight font-medium text-tinta sm:text-4xl lg:text-5xl"
            >
              Pelatihan Batik Shibori untuk Anak & Penyandang Disabilitas
            </h2>
            <span
              aria-hidden="true"
              className="mt-4 block h-0.5 w-14 bg-shibori"
            />
            <p className="mt-6 text-base leading-relaxed text-badan">
              Pelatihan di KamaKu dirancang dengan alat dan material ramah
              lingkungan, menjadikannya ideal untuk anak-anak dari berbagai
              usia. Fokus pelatihan ini adalah pada penyampaian ilmu yang
              bermanfaat untuk meningkatkan keterampilan dan pengetahuan
              peserta. Yang istimewa, pelatihan ini terbuka untuk penyandang
              disabilitas, menyediakan lingkungan yang inklusif dan mendukung
              perkembangan mereka.
            </p>
          </div>

          {/* Grid 3 Foto Dokumentasi Pelatihan (Placeholder siap isi) */}
          <div className="mt-12 grid gap-4 sm:grid-cols-3 sm:gap-6">
            {PELATIHAN_PHOTOS.map((photo) => (
              <figure key={photo.id} className="bg-white border border-garis">
                <div className="aspect-square w-full overflow-hidden bg-shibori-muda">
                  {photo.imageUrl ? (
                    <img
                      src={photo.imageUrl}
                      alt={photo.alt}
                      width={720}
                      height={720}
                      loading="lazy"
                      decoding="async"
                      className="h-full w-full object-cover"
                    />
                  ) : (
                    <div
                      role="img"
                      aria-label={`${photo.alt} (menunggu foto dokumentasi)`}
                      className="bg-shibori-pattern flex h-full w-full flex-col justify-between p-4"
                    >
                      <span className="self-start border border-garis bg-white/95 px-2.5 py-1 text-xs font-medium text-shibori-tua">
                        {photo.label}
                      </span>
                      <span className="border border-garis bg-white/95 px-2.5 py-1.5 text-xs text-badan">
                        Foto pelatihan segera hadir
                      </span>
                    </div>
                  )}
                </div>
                <figcaption className="border-t border-garis px-4 py-3 text-sm text-badan">
                  {photo.caption}
                </figcaption>
              </figure>
            ))}
          </div>

          {/* Poin Sorotan Pelatihan */}
          <div className="mt-12 grid gap-6 md:grid-cols-3">
            {PELATIHAN_HIGHLIGHTS.map((item) => (
              <div
                key={item.title}
                className="border border-garis bg-white p-6"
              >
                <h3 className="font-serif text-lg font-medium text-tinta">
                  {item.title}
                </h3>
                <p className="mt-2 text-sm leading-relaxed text-badan">
                  {item.description}
                </p>
              </div>
            ))}
          </div>

          {/* Ajakan Kolaborasi / Eksplorasi Koleksi */}
          <div className="mt-12 flex flex-col justify-between gap-6 border border-shibori-tua bg-shibori-tua p-6 text-white sm:p-8 lg:flex-row lg:items-center">
            <div className="max-w-2xl">
              <h3 className="font-serif text-2xl font-medium text-white">
                Tertarik Berkolaborasi atau Mengenal Karya KamaKu?
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-shibori-muda">
                Hubungi tim KamaKu untuk pertanyaan seputar kegiatan pelatihan
                atau jelajahi koleksi pre-order yang mendukung proses berkarya
                kami.
              </p>
            </div>
            <div className="flex flex-wrap gap-3">
              {whatsappHref && (
                <a
                  href={whatsappHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  className={cn(
                    buttonVariants({ variant: "inverse", size: "lg" }),
                    "w-full sm:w-auto"
                  )}
                >
                  <MessageCircle className="size-4" />
                  <span>Tanya Pelatihan</span>
                </a>
              )}
              <Link
                href="/products"
                className={cn(
                  buttonVariants({
                    variant: whatsappHref ? "inverseOutline" : "inverse",
                    size: "lg",
                  }),
                  "w-full sm:w-auto"
                )}
              >
                <span>Jelajahi Katalog</span>
                <ArrowRight className="size-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>
    </main>
  );
}
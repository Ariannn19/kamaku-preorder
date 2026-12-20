import type { Metadata } from "next";
import Link from "next/link";
import { ArrowRight, MapPin, MessageCircle } from "lucide-react";
import { buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export const metadata: Metadata = {
  title: "Tentang Kami & Pelatihan | KamaKu",
  description:
    "Profil resmi Kamaku beserta filosofi brand, misi sosial bersama penyandang disabilitas Down Syndrome, dan program pelatihan seni kain yang inklusif.",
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
    title: "Kesetiaan & Kepercayaan",
    description:
      "Warna biru dan filosofi bunga Alstroemeria menjadi simbol persahabatan setia, kehangatan hubungan, serta kepercayaan yang terus dijaga bersama pelanggan, mitra, dan komunitas.",
  },
  {
    number: "02",
    title: "Inklusivitas & Pemberdayaan",
    description:
      "Melalui pelatihan seni kain bersama penyandang disabilitas Down Syndrome, Kamaku memberi ruang untuk mengekspresikan kreativitas, bakat, serta menumbuhkan rasa percaya diri.",
  },
  {
    number: "03",
    title: "Karya Berdampak Positif",
    description:
      "Setiap produk lahir dari kerja keras dan dedikasi—menghadirkan desain unik sekaligus mendukung gerakan sosial yang berdampak nyata bagi lingkungan sekitar.",
  },
];

// Isi imageUrl dengan path lokal setelah foto profil disimpan di frontend/public/images/tentang-kami/
const PROFIL_MEDIA = {
  imageUrl: null as string | null,
  // Contoh setelah tersedia: "/images/tentang-kami/profil-kamaku.jpg"
  alt: "Perancang Kamaku bersama para model yang mengenakan koleksi busana batik shibori biru di atas panggung",
  placeholderLabel: "Foto profil Kamaku segera hadir",
};

// Setelah 3 foto dari kamaku.id/pelatihan/ diunduh ke frontend/public/images/pelatihan/,
// isi imageUrl masing-masing item dengan path lokalnya.
const PELATIHAN_PHOTOS: DocumentationPhoto[] = [
  {
    id: "pelatihan-1",
    label: "Dokumentasi 01",
    caption: "Peserta berfoto bersama hasil kain shibori biru",
    // Contoh: "/images/pelatihan/pelatihan-1.jpg"
    imageUrl: null,
    alt: "Peserta pelatihan Kamaku berfoto bersama sambil memegang kain shibori biru",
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
    alt: "Foto bersama peserta pelatihan inklusif Kamaku beserta hasil karya kain shibori",
  },
];

const PELATIHAN_HIGHLIGHTS = [
  {
    title: "Ramah Anak & Berbagai Usia",
    description:
      "Dirancang dengan alat dan material ramah lingkungan sehingga ideal dan nyaman untuk anak-anak dari berbagai usia.",
  },
  {
    title: "Keterampilan & Pengetahuan",
    description:
      "Berfokus pada penyampaian ilmu yang bermanfaat untuk meningkatkan keterampilan dan pengetahuan setiap peserta.",
  },
  {
    title: "Terbuka bagi Penyandang Disabilitas",
    description:
      "Menyediakan lingkungan belajar yang inklusif dan mendukung perkembangan seluruh peserta secara menyeluruh.",
  },
];

export default function TentangKamiPage() {
  const whatsapp = process.env.NEXT_PUBLIC_KAMAKU_WHATSAPP?.trim() || null;
  const whatsappHref = whatsapp
    ? `https://wa.me/${whatsapp.replace(/\D+/g, "")}?text=${encodeURIComponent(
        "Halo Kamaku, saya ingin mengetahui informasi lebih lanjut tentang program pelatihan."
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
              Tentang Kami
            </h1>
            <p className="mt-4 max-w-2xl text-base leading-relaxed text-shibori-muda">
              Mengenal filosofi warna biru dan nilai Alstroemeria di balik
              Kamaku, serta program pelatihan inklusif yang memberdayakan
              komunitas.
            </p>
          </div>

          <div className="mt-8 flex flex-wrap gap-3">
            <a
              href="#pelatihan-abk"
              className={buttonVariants({ variant: "inverse", size: "lg" })}
            >
              <span>Lihat Pelatihan</span>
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

      {/* Section 1: Profil Kamaku */}
      <section
        id="profil"
        aria-labelledby="judul-profil-kamaku"
        className="scroll-mt-32 bg-white sm:scroll-mt-28"
      >
        <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
          <div className="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
            {/* Foto di kiri (selaras dengan kamaku.id/profil/) */}
            <div className="lg:col-span-5">
              <div className="aspect-square w-full overflow-hidden border border-garis bg-shibori-muda">
                {PROFIL_MEDIA.imageUrl ? (
                  <img
                    src={PROFIL_MEDIA.imageUrl}
                    alt={PROFIL_MEDIA.alt}
                    width={960}
                    height={960}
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

            {/* Teks Profil di kanan */}
            <div className="lg:col-span-7">
              <p className="text-xs font-medium tracking-wider text-shibori uppercase">
                Profil
              </p>
              <h2
                id="judul-profil-kamaku"
                className="mt-2 font-serif text-3xl leading-tight font-medium text-tinta sm:text-4xl"
              >
                Kamaku
              </h2>
              <span
                aria-hidden="true"
                className="mt-4 block h-0.5 w-14 bg-shibori"
              />

              <div className="mt-6 space-y-4 text-base leading-relaxed text-badan">
                <p>
                  Kamaku hadir dengan membawa filosofi yang mendalam, di mana
                  setiap elemen dalam brand kami memiliki cerita dan makna.
                  Warna biru, yang menjadi salah satu warna utama dalam
                  identitas Kamaku, bukan sekadar pilihan estetika. Biru
                  melambangkan kesetiaan dan kepercayaan, dua nilai yang menjadi
                  fondasi hubungan yang kami bangun dengan pelanggan, mitra, dan
                  komunitas kami.
                </p>
                <p>
                  Seperti Alstroemeria, bunga yang dikenal akan simbolisme
                  persahabatan yang setia dan saling percaya, Kamaku juga ingin
                  tumbuh sebagai brand yang diakui atas kehangatan dalam
                  hubungan dan kepercayaan yang terjaga. Kami percaya bahwa
                  kesetiaan dan kepercayaan adalah kunci untuk membangun ikatan
                  yang kuat, baik dalam bisnis maupun dalam kehidupan
                  sehari-hari.
                </p>
                <p>
                  Namun, Kamaku lebih dari sekadar merek fashion. Kami memiliki
                  misi sosial yang kuat untuk menginspirasi dan memberdayakan
                  komunitas. Melalui program pelatihan seni kain, kami
                  melibatkan penyandang disabilitas Down Syndrome, memberi
                  mereka sarana untuk mengekspresikan kreativitas dan bakat
                  mereka. Program ini tidak hanya membantu mereka mengembangkan
                  keterampilan artistik tetapi juga meningkatkan rasa percaya
                  diri dan kebanggaan diri.
                </p>
                <p>
                  Setiap produk Kamaku adalah hasil dari kerja keras dan
                  dedikasi, menjadikannya bukan hanya sekadar pakaian, tetapi
                  juga simbol dari inklusivitas dan pemberdayaan. Dengan memilih
                  Kamaku, Anda tidak hanya mendapatkan produk berkualitas tinggi
                  dengan desain yang unik, tetapi juga mendukung gerakan sosial
                  yang berdampak positif.
                </p>
              </div>

              <div className="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-garis pt-6 text-sm text-badan">
                <div className="flex items-start gap-2">
                  <MapPin
                    className="mt-0.5 size-4 shrink-0 text-shibori"
                    aria-hidden="true"
                  />
                  <div>
                    <p className="font-medium text-tinta">Workshop Bandung</p>
                    <p>
                      Didirikan 2021 oleh Ratri Werdiningsih Kalungsari · Jl.
                      Riau No. 114, Bandung
                    </p>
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
          </div>

          {/* 3 Nilai Inti Kamaku */}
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

      {/* Section 2: Kampanye Pelatihan */}
      <section
        id="pelatihan-abk"
        aria-labelledby="judul-pelatihan-abk"
        className="scroll-mt-32 border-t border-garis bg-shibori-muda/25 sm:scroll-mt-28"
      >
        <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
          <div className="max-w-3xl">
            <span className="inline-block border border-shibori/30 bg-white px-2.5 py-1 text-xs font-medium text-shibori-tua">
              Pelatihan &amp; Kampanye Inklusif
            </span>
            <h2
              id="judul-pelatihan-abk"
              className="mt-4 font-serif text-3xl leading-tight font-medium text-tinta sm:text-4xl lg:text-5xl"
            >
              Pelatihan
            </h2>
            <span
              aria-hidden="true"
              className="mt-4 block h-0.5 w-14 bg-shibori"
            />
            <p className="mt-6 text-base leading-relaxed text-badan">
              Pelatihan di Kamaku dirancang dengan alat dan material ramah
              lingkungan, menjadikannya ideal untuk anak-anak dari berbagai
              usia. Fokus pelatihan ini adalah pada penyampaian ilmu yang
              bermanfaat untuk meningkatkan keterampilan dan pengetahuan
              peserta. Yang istimewa, pelatihan ini terbuka untuk penyandang
              disabilitas, menyediakan lingkungan yang inklusif dan mendukung
              perkembangan mereka.
            </p>
          </div>

          {/* Grid 3 Foto Dokumentasi Pelatihan (selaras dengan kamaku.id/pelatihan/) */}
          <div className="mt-12 grid gap-4 sm:grid-cols-3 sm:gap-6">
            {PELATIHAN_PHOTOS.map((photo) => (
              <figure key={photo.id} className="border border-garis bg-white">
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
                Tertarik Berkolaborasi atau Mengenal Karya Kamaku?
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-shibori-muda">
                Hubungi tim kami untuk informasi seputar kegiatan pelatihan atau
                jelajahi koleksi pre-order yang turut mendukung gerakan
                inklusivitas dan pemberdayaan.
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
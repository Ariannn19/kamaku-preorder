import Link from "next/link";
import { Suspense } from "react";
import { connection } from "next/server";
import { Separator } from "@/components/ui/separator";

async function CopyrightYear() {
  await connection();
  return <>{new Date().getFullYear()}</>;
}

export function SiteFooter() {
  const whatsapp = process.env.NEXT_PUBLIC_KAMAKU_WHATSAPP?.trim() || null;
  const instagram = process.env.NEXT_PUBLIC_KAMAKU_INSTAGRAM?.trim() || null;
  const email = process.env.NEXT_PUBLIC_KAMAKU_EMAIL?.trim() || null;
  const hasContact = Boolean(whatsapp || instagram || email);

  const mapsQuery = encodeURIComponent("Jl. Riau No. 114, Bandung");
  const normalizedInstagram = instagram ? instagram.replace(/^@+/, "") : null;

  const kelasTautan =
    "inline-flex min-h-11 items-center text-sm text-white underline underline-offset-4 hover:text-shibori-muda focus-visible:outline-white";

  return (
    <footer className="bg-shibori-tua text-shibori-muda">
      <div className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div className="grid gap-12 lg:grid-cols-[1.3fr_1fr_1fr_1fr]">
          <div>
            <p className="font-serif text-3xl font-semibold text-white">
              KamaKu
            </p>
            <p className="mt-4 max-w-xs text-sm leading-relaxed text-shibori-muda">
              Katalog batik shibori pre-order dari Bandung. Menghadirkan siluet
              kontemporer yang dibuat terbatas sesuai jadwal produksi.
            </p>
            <Link href="/tentang-kami" className={`${kelasTautan} mt-3`}>
              Tentang Kami & Pelatihan ABK
            </Link>
          </div>

          <section aria-labelledby="footer-kontak">
            <h2
              id="footer-kontak"
              className="font-serif text-lg font-semibold text-white"
            >
              Kontak KamaKu
            </h2>
            {hasContact ? (
              <ul className="mt-4 space-y-2 text-sm">
                {whatsapp && (
                  <li>
                    <span className="block text-shibori-muda/80">WhatsApp</span>
                    <a
                      href={`https://wa.me/${whatsapp.replace(/\D+/g, "")}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className={kelasTautan}
                    >
                      {whatsapp}
                    </a>
                  </li>
                )}
                {normalizedInstagram && (
                  <li>
                    <span className="block text-shibori-muda/80">Instagram</span>
                    <a
                      href={`https://instagram.com/${normalizedInstagram}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className={kelasTautan}
                    >
                      @{normalizedInstagram}
                    </a>
                  </li>
                )}
                {email && (
                  <li>
                    <span className="block text-shibori-muda/80">Email</span>
                    <a
                      href={`mailto:${email}`}
                      className={`${kelasTautan} break-all`}
                    >
                      {email}
                    </a>
                  </li>
                )}
              </ul>
            ) : (
              <p className="mt-4 text-sm text-shibori-muda">
                Kontak belum tersedia.
              </p>
            )}
          </section>

          <section aria-labelledby="footer-lokasi">
            <h2
              id="footer-lokasi"
              className="font-serif text-lg font-semibold text-white"
            >
              Lokasi Workshop
            </h2>
            <address className="mt-4 text-sm not-italic leading-relaxed text-shibori-muda">
              Jl. Riau No. 114, Bandung
            </address>
            <a
              href={`https://www.google.com/maps/search/?api=1&query=${mapsQuery}`}
              target="_blank"
              rel="noopener noreferrer"
              className={kelasTautan}
            >
              Buka di Google Maps
            </a>
          </section>

          <section aria-labelledby="footer-jadwal">
            <h2
              id="footer-jadwal"
              className="font-serif text-lg font-semibold text-white"
            >
              Info Jadwal PO
            </h2>
            <p className="mt-4 text-sm leading-relaxed text-shibori-muda">
              Tanggal buka dan tutup PO tertera pada setiap produk. Produk event
              mengikuti jadwal event.
            </p>
            <Link href="/products" className={kelasTautan}>
              Lihat jadwal di katalog
            </Link>
          </section>
        </div>

        <Separator className="my-10 bg-white/15" />

        <div className="flex flex-wrap items-center justify-between gap-4 text-sm text-shibori-muda/80">
          <p>
            &copy;{" "}
            <Suspense fallback={2026}>
              <CopyrightYear />
            </Suspense>{" "}
            KamaKu. Seluruh hak cipta dilindungi.
          </p>
          <p>Bandung, Indonesia</p>
        </div>
      </div>
    </footer>
  );
}
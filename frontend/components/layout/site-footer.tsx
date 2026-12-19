import { Suspense } from "react";
import { connection } from "next/server";
import { laravelPath } from "@/lib/home";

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

  return (
    <footer className="mt-16 border-t border-garis bg-white">
      <div className="mx-auto grid w-full max-w-6xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1.2fr_1fr_1fr] lg:px-8">
        <section aria-labelledby="footer-kontak">
          <h2 id="footer-kontak" className="font-serif text-lg font-semibold text-tinta">
            Kontak KamaKu
          </h2>
          <span aria-hidden="true" className="mt-3 block h-0.5 w-10 bg-shibori" />
          {hasContact ? (
            <ul className="mt-4 space-y-3 text-sm">
              {whatsapp && (
                <li>
                  <span className="block text-badan">WhatsApp</span>
                  <a
                    href={`https://wa.me/${whatsapp.replace(/\D+/g, "")}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex min-h-11 items-center text-tinta underline underline-offset-4 hover:text-shibori"
                  >
                    {whatsapp}
                  </a>
                </li>
              )}
              {normalizedInstagram && (
                <li>
                  <span className="block text-badan">Instagram</span>
                  <a
                    href={`https://instagram.com/${normalizedInstagram}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex min-h-11 items-center text-tinta underline underline-offset-4 hover:text-shibori"
                  >
                    @{normalizedInstagram}
                  </a>
                </li>
              )}
              {email && (
                <li>
                  <span className="block text-badan">Email</span>
                  <a
                    href={`mailto:${email}`}
                    className="inline-flex min-h-11 items-center break-all text-tinta underline underline-offset-4 hover:text-shibori"
                  >
                    {email}
                  </a>
                </li>
              )}
            </ul>
          ) : (
            <p className="mt-4 text-sm text-badan">Kontak belum tersedia.</p>
          )}
        </section>

        <section aria-labelledby="footer-lokasi">
          <h2 id="footer-lokasi" className="font-serif text-lg font-semibold text-tinta">
            Lokasi Workshop
          </h2>
          <span aria-hidden="true" className="mt-3 block h-0.5 w-10 bg-shibori" />
          <address className="mt-4 text-sm not-italic leading-relaxed text-badan">
            Jl. Riau No. 114, Bandung
          </address>
          <a
            href={`https://www.google.com/maps/search/?api=1&query=${mapsQuery}`}
            target="_blank"
            rel="noopener noreferrer"
            className="mt-2 inline-flex min-h-11 items-center text-sm text-tinta underline underline-offset-4 hover:text-shibori"
          >
            Buka di Google Maps
          </a>
        </section>

        <section aria-labelledby="footer-jadwal">
          <h2 id="footer-jadwal" className="font-serif text-lg font-semibold text-tinta">
            Info Jadwal PO
          </h2>
          <span aria-hidden="true" className="mt-3 block h-0.5 w-10 bg-shibori" />
          <p className="mt-4 text-sm leading-relaxed text-badan">
            Tanggal buka dan tutup PO tertera pada setiap produk. Produk event mengikuti jadwal event.
          </p>
          <a
            href={laravelPath("/products")}
            className="mt-2 inline-flex min-h-11 items-center text-sm text-tinta underline underline-offset-4 hover:text-shibori"
          >
            Lihat jadwal di katalog
          </a>
        </section>
      </div>

      <div className="border-t border-garis">
        <p className="mx-auto w-full max-w-6xl px-4 py-4 text-sm text-badan sm:px-6 lg:px-8">
          &copy;{" "}
          <Suspense fallback={2026}>
            <CopyrightYear />
          </Suspense>{" "}
          KamaKu
        </p>
      </div>
    </footer>
  );
}
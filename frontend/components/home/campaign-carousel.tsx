"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { Button, buttonVariants } from "@/components/ui/button";
import { formatRentangTanggal } from "@/lib/home";
import { cn } from "@/lib/utils";
import type { HomeBanner } from "@/types/home";

interface CampaignSlide {
  id: string;
  label: string;
  title: string;
  description: string;
  meta: string | null;
  ctaLabel: string;
  ctaHref: string;
  imageUrl: string | null;
  imageAlt: string;
}

const DEFAULT_CAMPAIGN_SLIDES: CampaignSlide[] = [
  {
    id: "campaign-inklusif",
    label: "Kampanye Inklusif",
    title: "Berkarya Bersama Pengrajin & Anak Berkebutuhan Khusus",
    description:
      "Sebagian kain dan busana KamaKu dikerjakan bersama pengrajin lokal serta penyandang disabilitas, termasuk Down Syndrome.",
    meta: "Kolaborasi Bandung • Sejak 2021",
    ctaLabel: "Lihat Profil & Pelatihan",
    ctaHref: "/tentang-kami#pelatihan-abk",
    // Isi dengan path lokal setelah foto tersedia, mis. "/images/kampanye-abk.jpg"
    imageUrl: null,
    imageAlt: "Dokumentasi karya kolaborasi KamaKu",
  },
  {
    id: "koleksi-shibori",
    label: "Koleksi Reguler",
    title: "Shibori Collection",
    description:
      "Siluet harian bernuansa biru shibori yang diproduksi berkala melalui sistem pre-order agar kualitas tiap lembar terjaga.",
    meta: "Pre-Order Reguler",
    ctaLabel: "Lihat Koleksi",
    ctaHref: "/products?tipe=general",
    // Isi dengan path lokal setelah foto tersedia, mis. "/images/shibori-collection.jpg"
    imageUrl: null,
    imageAlt: "Koleksi shibori reguler KamaKu",
  },
  {
    id: "edisi-event",
    label: "Edisi Terbatas & OTS",
    title: "Koleksi Khusus Event & Festival",
    description:
      "Dirilis mengikuti jadwal acara pilihan, lengkap dengan opsi pengambilan langsung di booth OTS selama event berlangsung.",
    meta: "Ikuti Jadwal Event",
    ctaLabel: "Lihat Edisi Event",
    ctaHref: "/products?tipe=event",
    imageUrl: null,
    imageAlt: "Koleksi edisi event dan booth OTS KamaKu",
  },
];

function bannerToSlide(banner: HomeBanner): CampaignSlide {
  const tanggal = formatRentangTanggal(
    banner.tanggal_mulai,
    banner.tanggal_berakhir
  );
  const metaParts = [tanggal, banner.lokasi_booth_ots].filter(Boolean);

  return {
    id: `banner-${banner.id}`,
    label: "Edisi Event Aktif",
    title: banner.nama_event,
    description:
      banner.deskripsi ??
      "Lihat koleksi khusus event dan jadwal pre-order atau booth OTS yang sedang berjalan.",
    meta: metaParts.length > 0 ? metaParts.join(" · ") : null,
    ctaLabel: "Lihat Edisi Event",
    ctaHref: "/products?tipe=event",
    imageUrl: banner.banner_url,
    imageAlt: `Banner ${banner.nama_event}`,
  };
}

interface CampaignCarouselProps {
  banners?: HomeBanner[];
}

export function CampaignCarousel({ banners = [] }: CampaignCarouselProps) {
  const slides: CampaignSlide[] = [
    ...banners.map(bannerToSlide),
    ...DEFAULT_CAMPAIGN_SLIDES,
  ];
  const total = slides.length;

  const trackRef = useRef<HTMLDivElement>(null);
  const [activeIndex, setActiveIndex] = useState(0);

  useEffect(() => {
    const track = trackRef.current;
    if (!track || total <= 1) {
      return;
    }

    let rafId = 0;

    function syncActiveSlide() {
      if (!track) {
        return;
      }
      const items = track.querySelectorAll<HTMLElement>("[data-carousel-slide]");
      if (items.length === 0) {
        return;
      }

      const trackCenter = track.scrollLeft + track.clientWidth / 2;
      let closestIdx = 0;
      let closestDist = Number.POSITIVE_INFINITY;

      items.forEach((item, index) => {
        const itemCenter = item.offsetLeft + item.offsetWidth / 2;
        const dist = Math.abs(itemCenter - trackCenter);
        if (dist < closestDist) {
          closestDist = dist;
          closestIdx = index;
        }
      });

      setActiveIndex((prev) => (prev === closestIdx ? prev : closestIdx));
    }

    function handleScroll() {
      cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(syncActiveSlide);
    }

    track.addEventListener("scroll", handleScroll, { passive: true });
    return () => {
      cancelAnimationFrame(rafId);
      track.removeEventListener("scroll", handleScroll);
    };
  }, [total]);

  function goToSlide(targetIndex: number) {
    const normalized = ((targetIndex % total) + total) % total;
    const track = trackRef.current;
    if (!track) {
      return;
    }

    const items = track.querySelectorAll<HTMLElement>("[data-carousel-slide]");
    const target = items[normalized];
    if (!target) {
      return;
    }

    const prefersReduced = window.matchMedia(
      "(prefers-reduced-motion: reduce)"
    ).matches;
    const left =
      target.offsetLeft - (track.clientWidth - target.offsetWidth) / 2;

    track.scrollTo({
      left: Math.max(0, left),
      behavior: prefersReduced ? "auto" : "smooth",
    });
    setActiveIndex(normalized);
  }

  function handleKeyDown(event: React.KeyboardEvent<HTMLElement>) {
    if (total <= 1) {
      return;
    }
    if (event.key === "ArrowLeft") {
      event.preventDefault();
      goToSlide(activeIndex - 1);
    } else if (event.key === "ArrowRight") {
      event.preventDefault();
      goToSlide(activeIndex + 1);
    }
  }

  const formatNomor = (num: number) => String(num).padStart(2, "0");

  return (
    <section
      aria-roledescription="carousel"
      aria-label="Sorotan kampanye dan koleksi KamaKu"
      onKeyDown={handleKeyDown}
      className="relative bg-shibori-tua py-6 text-white sm:py-8"
    >
      <div className="relative">
        {/* Track scrollable dengan efek slide kiri-kanan mengintip */}
        <div
          ref={trackRef}
          className="relative flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 sm:gap-6 sm:px-14 lg:px-[max(6rem,calc((100%_-_64rem)/2))] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
          {slides.map((slide, index) => {
            const isActive = index === activeIndex;

            return (
              <article
                key={slide.id}
                data-carousel-slide
                role="group"
                aria-roledescription="slide"
                aria-label={`${index + 1} dari ${total}: ${slide.title}`}
                className={cn(
                  "grid w-full max-w-5xl shrink-0 snap-center overflow-hidden border transition-opacity duration-300 md:min-h-[340px] md:grid-cols-12",
                  isActive
                    ? "border-white/25 bg-shibori opacity-100"
                    : "border-white/10 bg-shibori opacity-45 hover:opacity-75"
                )}
              >
                {/* Kolom teks */}
                <div className="order-2 flex flex-col justify-between gap-6 p-6 sm:p-8 md:order-1 md:col-span-5 lg:p-10">
                  <div>
                    <span className="inline-block border border-white/30 px-2.5 py-1 text-xs font-medium text-shibori-muda">
                      {slide.label}
                    </span>

                    <h2 className="mt-4 font-serif text-2xl leading-tight font-medium text-white sm:text-3xl lg:text-[2rem]">
                      {slide.title}
                    </h2>

                    <p className="mt-3 text-sm leading-relaxed text-shibori-muda">
                      {slide.description}
                    </p>
                  </div>

                  <div className="space-y-4">
                    {slide.meta && (
                      <p className="border-t border-white/15 pt-3 text-xs text-shibori-muda/90">
                        {slide.meta}
                      </p>
                    )}

                    {slide.ctaHref.startsWith("/") ? (
                      <Link
                        href={slide.ctaHref}
                        className={cn(
                          buttonVariants({ variant: "inverse" }),
                          "w-full sm:w-auto"
                        )}
                      >
                        <span>{slide.ctaLabel}</span>
                        <ArrowRight className="size-4" />
                      </Link>
                    ) : (
                      <a
                        href={slide.ctaHref}
                        className={cn(
                          buttonVariants({ variant: "inverse" }),
                          "w-full sm:w-auto"
                        )}
                      >
                        <span>{slide.ctaLabel}</span>
                        <ArrowRight className="size-4" />
                      </a>
                    )}
                  </div>
                </div>

                {/* Kolom foto kampanye */}
                <div className="order-1 h-52 w-full overflow-hidden bg-shibori-muda md:order-2 md:col-span-7 md:h-auto">
                  {slide.imageUrl ? (
                    <img
                      src={slide.imageUrl}
                      alt={slide.imageAlt}
                      width={1200}
                      height={720}
                      loading={index === 0 ? "eager" : "lazy"}
                      fetchPriority={index === 0 ? "high" : "auto"}
                      decoding="async"
                      className="h-full w-full object-cover"
                    />
                  ) : (
                    <div
                      role="img"
                      aria-label={`${slide.imageAlt} belum tersedia`}
                      className="bg-shibori-pattern flex h-full w-full items-end p-5"
                    >
                      <span className="border border-garis bg-white/90 px-2.5 py-1 text-xs text-badan">
                        Foto kampanye segera hadir
                      </span>
                    </div>
                  )}
                </div>
              </article>
            );
          })}
        </div>

        {/* Panah kiri-kanan di desktop (dibungkus bg solid agar tidak tembus) */}
        {total > 1 && (
          <>
            <div className="absolute left-4 top-1/2 z-10 hidden -translate-y-1/2 bg-shibori-tua md:block lg:left-6">
              <Button
                type="button"
                variant="inverseOutline"
                size="icon"
                aria-label="Slide sebelumnya"
                onClick={() => goToSlide(activeIndex - 1)}
              >
                <ArrowLeft className="size-4" />
              </Button>
            </div>
            <div className="absolute right-4 top-1/2 z-10 hidden -translate-y-1/2 bg-shibori-tua md:block lg:right-6">
              <Button
                type="button"
                variant="inverseOutline"
                size="icon"
                aria-label="Slide berikutnya"
                onClick={() => goToSlide(activeIndex + 1)}
              >
                <ArrowRight className="size-4" />
              </Button>
            </div>
          </>
        )}
      </div>

      {/* Bar bawah: counter 01 / 03, indikator batang tegas, panah mobile */}
      {total > 1 && (
        <div className="mx-auto mt-5 flex w-full max-w-5xl items-center justify-between gap-4 px-4 sm:px-6 md:justify-center">
          <div className="flex items-center gap-4">
            <p
              aria-live="polite"
              className="text-sm font-medium tabular-nums text-shibori-muda"
            >
              {formatNomor(activeIndex + 1)} / {formatNomor(total)}
            </p>

            <div className="flex items-center gap-1" role="group" aria-label="Pilih slide">
              {slides.map((slide, index) => {
                const isActive = index === activeIndex;
                return (
                  <button
                    key={slide.id}
                    type="button"
                    aria-label={`Ke slide ${index + 1}: ${slide.title}`}
                    aria-current={isActive ? "true" : undefined}
                    onClick={() => goToSlide(index)}
                    className="flex min-h-11 items-center px-1 focus-visible:outline-white"
                  >
                    <span
                      className={cn(
                        "block h-1 transition-all",
                        isActive ? "w-8 bg-white" : "w-3 bg-white/35"
                      )}
                    />
                  </button>
                );
              })}
            </div>
          </div>

          <div className="flex items-center gap-2 md:hidden">
            <Button
              type="button"
              variant="inverseOutline"
              size="icon"
              aria-label="Slide sebelumnya"
              onClick={() => goToSlide(activeIndex - 1)}
            >
              <ArrowLeft className="size-4" />
            </Button>
            <Button
              type="button"
              variant="inverseOutline"
              size="icon"
              aria-label="Slide berikutnya"
              onClick={() => goToSlide(activeIndex + 1)}
            >
              <ArrowRight className="size-4" />
            </Button>
          </div>
        </div>
      )}
    </section>
  );
}
"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonVariants } from "@/components/ui/button";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import type { CatalogCategory, CatalogEvent } from "@/types/products";

interface CatalogFiltersProps {
  tipeAktif: "" | "event" | "general";
  eventValue: string;
  kategoriValue: string;
  urutkanValue: string;
  totalText: string;
  categories: CatalogCategory[];
  events: CatalogEvent[];
}

export function CatalogFilters({
  tipeAktif,
  eventValue,
  kategoriValue,
  urutkanValue,
  totalText,
  categories,
  events,
}: CatalogFiltersProps) {
  const router = useRouter();
  const [kategori, setKategori] = useState(kategoriValue);
  const [event, setEvent] = useState(eventValue);
  const [urutkan, setUrutkan] = useState(urutkanValue || "terbaru");

  const activeTab =
    tipeAktif === "event" || tipeAktif === "general" ? tipeAktif : "all";
  const hasActiveFilter = Boolean(
    tipeAktif || eventValue || kategoriValue || (urutkanValue && urutkanValue !== "terbaru")
  );

  function handleTabChange(value: string) {
    const params = new URLSearchParams();
    if (value === "event" || value === "general") {
      params.set("tipe", value);
    }
    if (kategori) {
      params.set("kategori", kategori);
    }
    if (urutkan && urutkan !== "terbaru") {
      params.set("urutkan", urutkan);
    }
    const qs = params.toString();
    router.push(qs ? `/products?${qs}` : "/products");
  }

  function handleSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const params = new URLSearchParams();

    if (event) {
      params.set("event", event);
    } else if (tipeAktif === "event" || tipeAktif === "general") {
      params.set("tipe", tipeAktif);
    }

    if (kategori) {
      params.set("kategori", kategori);
    }
    if (urutkan && urutkan !== "terbaru") {
      params.set("urutkan", urutkan);
    }

    const qs = params.toString();
    router.push(qs ? `/products?${qs}` : "/products");
  }

  const kelasSelect =
    "h-11 w-full rounded-none border border-garis bg-white px-3 text-sm text-tinta focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shibori";

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4 border-b border-garis">
        <Tabs
          value={activeTab}
          onValueChange={(value) => {
            if (typeof value === "string") {
              handleTabChange(value);
            }
          }}
        >
          <TabsList variant="line" aria-label="Tipe katalog">
            <TabsTrigger value="all">Semua Katalog</TabsTrigger>
            <TabsTrigger value="event">Katalog Event</TabsTrigger>
            <TabsTrigger value="general">Katalog General</TabsTrigger>
          </TabsList>
        </Tabs>

        <p className="pb-3 text-sm tabular-nums text-badan">{totalText}</p>
      </div>

      <form
        onSubmit={handleSubmit}
        className="grid gap-4 border border-garis bg-white p-4 sm:p-5 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end"
      >
        <div>
          <label
            htmlFor="filter-kategori"
            className="mb-1.5 block text-sm font-medium text-tinta"
          >
            Kategori
          </label>
          <select
            id="filter-kategori"
            name="kategori"
            value={kategori}
            onChange={(e) => setKategori(e.target.value)}
            className={kelasSelect}
          >
            <option value="">Semua Kategori</option>
            {categories.map((cat) => (
              <option key={cat.id} value={cat.slug}>
                {cat.nama_kategori}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label
            htmlFor="filter-event"
            className="mb-1.5 block text-sm font-medium text-tinta"
          >
            Event / Tipe
          </label>
          <select
            id="filter-event"
            name="event"
            value={event}
            onChange={(e) => setEvent(e.target.value)}
            className={kelasSelect}
          >
            <option value="">
              {tipeAktif === "event"
                ? "Semua Event"
                : "Semua Event & General"}
            </option>
            <option value="general">General (Non-Event)</option>
            {events.map((ev) => (
              <option key={ev.id} value={String(ev.id)}>
                {ev.nama_event}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label
            htmlFor="filter-urutkan"
            className="mb-1.5 block text-sm font-medium text-tinta"
          >
            Urutkan
          </label>
          <select
            id="filter-urutkan"
            name="urutkan"
            value={urutkan}
            onChange={(e) => setUrutkan(e.target.value)}
            className={kelasSelect}
          >
            <option value="terbaru">Terbaru</option>
            <option value="harga_terendah">Harga Terendah</option>
            <option value="harga_tertinggi">Harga Tertinggi</option>
          </select>
        </div>

        <div className="flex flex-wrap gap-2">
          <Button type="submit">Terapkan Filter</Button>
          {hasActiveFilter && (
            <Link
              href="/products"
              className={buttonVariants({ variant: "outline" })}
            >
              Reset
            </Link>
          )}
        </div>
      </form>
    </div>
  );
}
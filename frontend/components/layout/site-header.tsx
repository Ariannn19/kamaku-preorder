"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { Menu } from "lucide-react";
import { buttonVariants } from "@/components/ui/button";
import { Separator } from "@/components/ui/separator";
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from "@/components/ui/sheet";
import { laravelPath } from "@/lib/home";
import { cn } from "@/lib/utils";

export function SiteHeader() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);

  const isHomeActive = pathname === "/";

  const navItems = [
    { label: "Home", href: "/", isExternal: false, active: isHomeActive },
    {
      label: "Koleksi",
      href: laravelPath("/products"),
      isExternal: true,
      active: false,
    },
    {
      label: "Edisi Event",
      href: laravelPath("/products?tipe=event"),
      isExternal: true,
      active: false,
    },
    {
      label: "Cara PO",
      href: "#alur-po",
      isExternal: false,
      active: false,
    },
  ];

  const kelasLink =
    "flex min-h-11 items-center border-b-2 text-sm font-medium transition-colors hover:text-shibori";

  return (
    <div className="sticky top-0 z-40">
      <div className="bg-shibori-tua px-4 py-2 text-center text-sm text-shibori-muda">
        Pre-order batik shibori Bandung. Produksi terbatas sesuai jadwal PO.
      </div>

      <header className="border-b border-garis bg-white">
        <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
          <div className="flex items-center gap-10">
            <Link
              href="/"
              className="font-serif text-2xl font-semibold tracking-tight text-shibori-tua"
            >
              KamaKu
            </Link>

            <nav
              aria-label="Navigasi utama"
              className="hidden items-stretch gap-7 self-stretch md:flex"
            >
              {navItems.map((item) =>
                item.isExternal ? (
                  <a
                    key={item.label}
                    href={item.href}
                    className={cn(kelasLink, "border-transparent text-badan")}
                  >
                    {item.label}
                  </a>
                ) : (
                  <Link
                    key={item.label}
                    href={item.href}
                    aria-current={item.active ? "page" : undefined}
                    className={cn(
                      kelasLink,
                      item.active
                        ? "border-shibori text-shibori"
                        : "border-transparent text-badan"
                    )}
                  >
                    {item.label}
                  </Link>
                )
              )}
            </nav>
          </div>

          <div className="hidden items-center gap-2 md:flex">
            <a
              href={laravelPath("/login")}
              className={buttonVariants({ variant: "ghost" })}
            >
              Login
            </a>
            <a
              href={laravelPath("/register")}
              className={buttonVariants({ variant: "default" })}
            >
              Register
            </a>
          </div>

          <div className="md:hidden">
            <Sheet open={open} onOpenChange={setOpen}>
              <SheetTrigger
                aria-label="Buka menu navigasi"
                className={buttonVariants({ variant: "outline" })}
              >
                <Menu className="size-4" />
                <span>Menu</span>
              </SheetTrigger>

              <SheetContent side="right" className="w-[300px] bg-white p-6">
                <SheetHeader className="text-left">
                  <SheetTitle className="font-serif text-2xl font-semibold text-shibori-tua">
                    KamaKu
                  </SheetTitle>
                </SheetHeader>

                <Separator className="my-5 bg-garis" />

                <nav aria-label="Navigasi seluler" className="flex flex-col">
                  {navItems.map((item) =>
                    item.isExternal ? (
                      <a
                        key={item.label}
                        href={item.href}
                        onClick={() => setOpen(false)}
                        className="flex min-h-11 items-center text-base font-medium text-tinta hover:text-shibori"
                      >
                        {item.label}
                      </a>
                    ) : (
                      <Link
                        key={item.label}
                        href={item.href}
                        onClick={() => setOpen(false)}
                        aria-current={item.active ? "page" : undefined}
                        className={cn(
                          "flex min-h-11 items-center text-base font-medium hover:text-shibori",
                          item.active ? "text-shibori" : "text-tinta"
                        )}
                      >
                        {item.label}
                      </Link>
                    )
                  )}
                </nav>

                <Separator className="my-5 bg-garis" />

                <div className="flex flex-col gap-2.5">
                  <a
                    href={laravelPath("/login")}
                    onClick={() => setOpen(false)}
                    className={cn(
                      buttonVariants({ variant: "outline" }),
                      "w-full"
                    )}
                  >
                    Login
                  </a>
                  <a
                    href={laravelPath("/register")}
                    onClick={() => setOpen(false)}
                    className={cn(
                      buttonVariants({ variant: "default" }),
                      "w-full"
                    )}
                  >
                    Register
                  </a>
                </div>
              </SheetContent>
            </Sheet>
          </div>
        </div>
      </header>
    </div>
  );
}

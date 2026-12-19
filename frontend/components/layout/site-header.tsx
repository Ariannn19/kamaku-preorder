"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { laravelPath } from "@/lib/home";

export function SiteHeader() {
  const pathname = usePathname();
  const [menuOpen, setMenuOpen] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);
  const toggleRef = useRef<HTMLButtonElement>(null);

  const isHomeActive = pathname === "/";

  useEffect(() => {
    if (!menuOpen) {
      return;
    }

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === "Escape") {
        setMenuOpen(false);
        toggleRef.current?.focus();
      }
    }

    function handleClickOutside(event: MouseEvent) {
      if (
        containerRef.current &&
        !containerRef.current.contains(event.target as Node)
      ) {
        setMenuOpen(false);
      }
    }

    document.addEventListener("keydown", handleKeyDown);
    document.addEventListener("click", handleClickOutside);

    return () => {
      document.removeEventListener("keydown", handleKeyDown);
      document.removeEventListener("click", handleClickOutside);
    };
  }, [menuOpen]);

  return (
    <header className="border-b border-garis bg-white">
      <div
        ref={containerRef}
        className="relative mx-auto flex h-16 w-full max-w-6xl items-stretch justify-between px-4 sm:px-6 lg:px-8"
      >
        <Link
          href="/"
          className="flex items-center font-serif text-2xl font-semibold text-tinta"
        >
          KamaKu
        </Link>

        {/* Navigasi desktop */}
        <div className="hidden items-stretch gap-6 md:flex">
          <nav aria-label="Navigasi utama" className="flex items-stretch gap-1">
            <Link
              href="/"
              aria-current={isHomeActive ? "page" : undefined}
              className={`flex items-center border-b-2 px-3 text-sm font-medium ${
                isHomeActive
                  ? "border-shibori text-tinta"
                  : "border-transparent text-badan hover:border-garis hover:text-tinta"
              }`}
            >
              Home
            </Link>
            <a
              href={laravelPath("/products")}
              className="flex items-center border-b-2 border-transparent px-3 text-sm font-medium text-badan hover:border-garis hover:text-tinta"
            >
              Produk
            </a>
          </nav>

          <div className="flex items-center gap-3">
            <div className="flex items-center border border-shibori text-sm font-medium">
              <a
                href={laravelPath("/login")}
                className="flex min-h-11 items-center px-4 text-shibori hover:bg-shibori-muda"
              >
                Login
              </a>
              <span aria-hidden="true" className="text-badan">
                /
              </span>
              <a
                href={laravelPath("/register")}
                className="flex min-h-11 items-center px-4 text-shibori hover:bg-shibori-muda"
              >
                Register
              </a>
            </div>
          </div>
        </div>

        {/* Tombol menu mobile */}
        <div className="flex items-center md:hidden">
          <button
            ref={toggleRef}
            type="button"
            aria-expanded={menuOpen}
            aria-controls="mobile-nav-panel"
            onClick={() => setMenuOpen((prev) => !prev)}
            className="flex min-h-11 items-center gap-2 border border-garis px-3 text-sm font-medium text-tinta hover:bg-shibori-muda"
          >
            <svg
              aria-hidden="true"
              width="18"
              height="18"
              viewBox="0 0 18 18"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.5"
            >
              <path d="M2 5h14M2 9h14M2 13h14" />
            </svg>
            <span>Menu</span>
          </button>

          {menuOpen && (
            <div
              id="mobile-nav-panel"
              className="absolute left-0 right-0 top-full z-40 border-y border-garis bg-white px-4 py-2 sm:px-6"
            >
              <nav aria-label="Navigasi seluler" className="flex flex-col">
                <Link
                  href="/"
                  aria-current={isHomeActive ? "page" : undefined}
                  onClick={() => setMenuOpen(false)}
                  className={`flex min-h-11 items-center border-b border-garis text-sm font-medium ${
                    isHomeActive ? "text-shibori" : "text-tinta"
                  }`}
                >
                  Home
                </Link>
                <a
                  href={laravelPath("/products")}
                  onClick={() => setMenuOpen(false)}
                  className="flex min-h-11 items-center border-b border-garis text-sm font-medium text-tinta"
                >
                  Produk
                </a>
                <a
                  href={laravelPath("/login")}
                  onClick={() => setMenuOpen(false)}
                  className="flex min-h-11 items-center border-b border-garis text-sm font-medium text-tinta"
                >
                  Login
                </a>
                <a
                  href={laravelPath("/register")}
                  onClick={() => setMenuOpen(false)}
                  className="flex min-h-11 items-center text-sm font-medium text-tinta"
                >
                  Register
                </a>
              </nav>
            </div>
          )}
        </div>
      </div>
    </header>
  );
}
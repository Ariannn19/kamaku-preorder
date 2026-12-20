"use client";

import Link from "next/link";
import { usePathname, useSearchParams } from "next/navigation";
import { Suspense, useCallback, useEffect, useRef, useState } from "react";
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

interface NavItem {
  label: string;
  href: string;
  active: boolean;
}

interface AuthUser {
  id: number;
  name: string;
  email: string | null;
  role: string;
}

interface AuthState {
  status: "loading" | "guest" | "authenticated";
  user: AuthUser | null;
  csrfToken: string | null;
}

interface SessionResponse {
  authenticated: boolean;
  user: AuthUser | null;
  csrf_token?: string;
}

function buildNavItems(
  pathname: string,
  tipeParam: string,
  eventParam: string
): NavItem[] {
  const isHomeActive = pathname === "/";
  const isEventActive =
    pathname === "/products" &&
    (tipeParam === "event" || (eventParam !== "" && eventParam !== "general"));
  const isKoleksiActive = pathname === "/products" && !isEventActive;
  const isTentangActive = pathname === "/tentang-kami";

  return [
    { label: "Home", href: "/", active: isHomeActive },
    { label: "Koleksi", href: "/products", active: isKoleksiActive },
    {
      label: "Edisi Event",
      href: "/products?tipe=event",
      active: isEventActive,
    },
    { label: "Cara PO", href: "/#alur-po", active: false },
    { label: "Tentang Kami", href: "/tentang-kami", active: isTentangActive },
  ];
}

function scrollToSectionId(id: string): boolean {
  const target = document.getElementById(id);
  if (!target) {
    return false;
  }

  const prefersReduced = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  ).matches;
  target.scrollIntoView({
    behavior: prefersReduced ? "auto" : "smooth",
    block: "start",
  });
  return true;
}

function getRoleAction(role: string): { label: string; href: string } {
  if (role === "admin") {
    return { label: "Dashboard", href: laravelPath("/admin/dashboard") };
  }
  if (role === "owner") {
    return { label: "Dashboard", href: laravelPath("/owner/dashboard") };
  }
  return { label: "Keranjang", href: laravelPath("/customer/keranjang") };
}

function NavLinkItem({
  item,
  className,
  onClick,
}: {
  item: NavItem;
  className: string;
  onClick: (event: React.MouseEvent<HTMLAnchorElement>, item: NavItem) => void;
}) {
  return (
    <Link
      href={item.href}
      scroll={!item.href.includes("#")}
      onClick={(event) => onClick(event, item)}
      aria-current={item.active ? "page" : undefined}
      className={className}
    >
      {item.label}
    </Link>
  );
}

function DesktopNavLinks({
  items,
  onLinkClick,
}: {
  items: NavItem[];
  onLinkClick: (event: React.MouseEvent<HTMLAnchorElement>, item: NavItem) => void;
}) {
  return (
    <nav
      aria-label="Navigasi utama"
      className="hidden items-stretch gap-7 self-stretch md:flex"
    >
      {items.map((item) => (
        <NavLinkItem
          key={item.label}
          item={item}
          onClick={onLinkClick}
          className={cn(
            "flex min-h-11 items-center border-b-2 text-sm font-medium transition-colors hover:text-shibori",
            item.active
              ? "border-shibori text-shibori"
              : "border-transparent text-badan"
          )}
        />
      ))}
    </nav>
  );
}

function DesktopNavWithParams({
  pathname,
  onLinkClick,
}: {
  pathname: string;
  onLinkClick: (event: React.MouseEvent<HTMLAnchorElement>, item: NavItem) => void;
}) {
  const searchParams = useSearchParams();
  const items = buildNavItems(
    pathname,
    searchParams.get("tipe") ?? "",
    searchParams.get("event") ?? ""
  );
  return <DesktopNavLinks items={items} onLinkClick={onLinkClick} />;
}

function MobileNavLinks({
  items,
  onLinkClick,
}: {
  items: NavItem[];
  onLinkClick: (event: React.MouseEvent<HTMLAnchorElement>, item: NavItem) => void;
}) {
  return (
    <nav aria-label="Navigasi seluler" className="flex flex-col">
      {items.map((item) => (
        <NavLinkItem
          key={item.label}
          item={item}
          onClick={onLinkClick}
          className={cn(
            "flex min-h-11 items-center text-base font-medium hover:text-shibori",
            item.active ? "text-shibori" : "text-tinta"
          )}
        />
      ))}
    </nav>
  );
}

function MobileNavWithParams({
  pathname,
  onLinkClick,
}: {
  pathname: string;
  onLinkClick: (event: React.MouseEvent<HTMLAnchorElement>, item: NavItem) => void;
}) {
  const searchParams = useSearchParams();
  const items = buildNavItems(
    pathname,
    searchParams.get("tipe") ?? "",
    searchParams.get("event") ?? ""
  );
  return <MobileNavLinks items={items} onLinkClick={onLinkClick} />;
}

export function SiteHeader() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [authState, setAuthState] = useState<AuthState>({
    status: "loading",
    user: null,
    csrfToken: null,
  });

  const pendingHashRef = useRef<string | null>(null);
  const authRequestIdRef = useRef(0);
  const fallbackItems = buildNavItems(pathname, "", "");

  const fetchAuthSession = useCallback(async () => {
    const requestId = ++authRequestIdRef.current;

    try {
      const response = await fetch(laravelPath("/auth/session"), {
        credentials: "include",
        cache: "no-store",
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        if (requestId === authRequestIdRef.current) {
          setAuthState({ status: "guest", user: null, csrfToken: null });
        }
        return;
      }

      const data = (await response.json()) as SessionResponse;
      if (requestId !== authRequestIdRef.current) {
        return;
      }

      if (data.authenticated && data.user) {
        setAuthState({
          status: "authenticated",
          user: data.user,
          csrfToken: data.csrf_token ?? null,
        });
      } else {
        setAuthState({
          status: "guest",
          user: null,
          csrfToken: data.csrf_token ?? null,
        });
      }
    } catch {
      if (requestId === authRequestIdRef.current) {
        setAuthState({ status: "guest", user: null, csrfToken: null });
      }
    }
  }, []);

  useEffect(() => {
    fetchAuthSession();

    const handleSync = () => {
      fetchAuthSession();
    };

    window.addEventListener("pageshow", handleSync);
    window.addEventListener("focus", handleSync);

    return () => {
      window.removeEventListener("pageshow", handleSync);
      window.removeEventListener("focus", handleSync);
    };
  }, [fetchAuthSession]);

  useEffect(() => {
    const hashId =
      pendingHashRef.current ||
      (window.location.hash ? window.location.hash.slice(1) : "");
    if (!hashId) {
      return;
    }

    let rafId = 0;
    let observer: MutationObserver | null = null;
    let timeoutId = 0;

    const tryScroll = () => {
      rafId = window.requestAnimationFrame(() => {
        if (scrollToSectionId(hashId)) {
          pendingHashRef.current = null;
          observer?.disconnect();
          observer = null;
          window.clearTimeout(timeoutId);
        }
      });
    };

    tryScroll();

    if (!document.getElementById(hashId)) {
      observer = new MutationObserver(() => {
        if (document.getElementById(hashId)) {
          tryScroll();
        }
      });
      observer.observe(document.body, { childList: true, subtree: true });

      timeoutId = window.setTimeout(() => {
        observer?.disconnect();
        observer = null;
        pendingHashRef.current = null;
      }, 5000);
    }

    return () => {
      window.cancelAnimationFrame(rafId);
      window.clearTimeout(timeoutId);
      observer?.disconnect();
    };
  }, [pathname]);

  function handleNavClick(
    event: React.MouseEvent<HTMLAnchorElement>,
    item: NavItem,
    closeSheet = false
  ) {
    if (closeSheet) {
      setOpen(false);
    }

    if (!item.href.startsWith("/#")) {
      pendingHashRef.current = null;
      return;
    }

    const hashId = item.href.slice(2);
    if (pathname === "/") {
      event.preventDefault();
      window.history.replaceState(null, "", item.href);
      if (closeSheet) {
        window.setTimeout(() => scrollToSectionId(hashId), 150);
      } else {
        scrollToSectionId(hashId);
      }
      return;
    }

    pendingHashRef.current = hashId;
  }

  async function handleLogout(closeSheet = false) {
    if (loggingOut) {
      return;
    }

    setLoggingOut(true);
    try {
      const headers: Record<string, string> = {
        Accept: "application/json",
      };
      if (authState.csrfToken) {
        headers["X-CSRF-TOKEN"] = authState.csrfToken;
      }

      const response = await fetch(laravelPath("/auth/logout"), {
        method: "POST",
        credentials: "include",
        headers,
      });

      if (response.ok) {
        const data = (await response.json()) as { csrf_token?: string };
        setAuthState({
          status: "guest",
          user: null,
          csrfToken: data.csrf_token ?? null,
        });
      } else {
        await fetchAuthSession();
      }
    } catch {
      await fetchAuthSession();
    } finally {
      setLoggingOut(false);
      if (closeSheet) {
        setOpen(false);
      }
    }
  }

  const activeUser = authState.status === "authenticated" ? authState.user : null;
  const roleAction = activeUser ? getRoleAction(activeUser.role) : null;
  const isCustomer = activeUser?.role === "customer";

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
              onClick={() => {
                pendingHashRef.current = null;
              }}
              className="font-serif text-2xl font-semibold tracking-tight text-shibori-tua"
            >
              KamaKu
            </Link>

            <Suspense
              fallback={
                <DesktopNavLinks
                  items={fallbackItems}
                  onLinkClick={(e, item) => handleNavClick(e, item, false)}
                />
              }
            >
              <DesktopNavWithParams
                pathname={pathname}
                onLinkClick={(e, item) => handleNavClick(e, item, false)}
              />
            </Suspense>
          </div>

          <div className="hidden items-center gap-2 md:flex">
            {authState.status === "loading" && (
              <div
                aria-hidden="true"
                className="h-10 w-36 bg-shibori-muda/40"
              />
            )}

            {authState.status === "guest" && (
              <>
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
              </>
            )}

            {activeUser && roleAction && (
              <>
                {isCustomer ? (
                  <a
                    href={laravelPath("/customer/pesanan-saya")}
                    className="max-w-[140px] truncate px-2 text-sm font-medium text-tinta hover:text-shibori"
                  >
                    {activeUser.name}
                  </a>
                ) : (
                  <span className="max-w-[140px] truncate px-2 text-sm font-medium text-tinta">
                    {activeUser.name}
                  </span>
                )}
                <a
                  href={roleAction.href}
                  className={buttonVariants({ variant: "outline", size: "sm" })}
                >
                  {roleAction.label}
                </a>
                <button
                  type="button"
                  disabled={loggingOut}
                  onClick={() => handleLogout(false)}
                  className={buttonVariants({ variant: "ghost", size: "sm" })}
                >
                  {loggingOut ? "Keluar..." : "Keluar"}
                </button>
              </>
            )}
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

                <Suspense
                  fallback={
                    <MobileNavLinks
                      items={fallbackItems}
                      onLinkClick={(e, item) => handleNavClick(e, item, true)}
                    />
                  }
                >
                  <MobileNavWithParams
                    pathname={pathname}
                    onLinkClick={(e, item) => handleNavClick(e, item, true)}
                  />
                </Suspense>

                <Separator className="my-5 bg-garis" />

                {authState.status === "authenticated" && activeUser && roleAction ? (
                  <div className="flex flex-col gap-2.5">
                    <p className="text-sm font-medium text-tinta">
                      {activeUser.name}
                    </p>
                    <a
                      href={roleAction.href}
                      onClick={() => setOpen(false)}
                      className={cn(
                        buttonVariants({ variant: "default" }),
                        "w-full"
                      )}
                    >
                      {roleAction.label}
                    </a>
                    {isCustomer && (
                      <a
                        href={laravelPath("/customer/pesanan-saya")}
                        onClick={() => setOpen(false)}
                        className={cn(
                          buttonVariants({ variant: "outline" }),
                          "w-full"
                        )}
                      >
                        Pesanan Saya
                      </a>
                    )}
                    <button
                      type="button"
                      disabled={loggingOut}
                      onClick={() => handleLogout(true)}
                      className={cn(
                        buttonVariants({ variant: "ghost" }),
                        "w-full"
                      )}
                    >
                      {loggingOut ? "Keluar..." : "Keluar"}
                    </button>
                  </div>
                ) : (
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
                )}
              </SheetContent>
            </Sheet>
          </div>
        </div>
      </header>
    </div>
  );
}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — KamaKu</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-neutral-900 font-sans antialiased">
<div class="min-h-screen flex">
    {{-- Sidebar Kiri (Sesuai Wireframe 7-11) --}}
    <aside class="w-60 bg-white border-r border-gray-200 flex flex-col justify-between shrink-0">
        <div>
            <div class="h-16 px-6 flex items-center gap-2.5 border-b border-gray-200">
                <div class="w-6 h-6 border border-neutral-800 flex items-center justify-center text-xs font-bold">K</div>
                <span class="font-bold text-lg tracking-tight">KamaKu</span>
            </div>

            <nav class="p-3 space-y-1 text-sm">
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-neutral-900 text-white font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.events.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.events.*') ? 'bg-neutral-900 text-white font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
                    <span>Event</span>
                </a>
                <a href="{{ route('admin.categories.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-neutral-900 text-white font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
                    <span>Kategori Tag</span>
                </a>
                @if(Route::has('admin.products.index'))
                    <a href="{{ route('admin.products.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.products.*') ? 'bg-neutral-900 text-white font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
                        <span>Katalog Produk</span>
                    </a>
                @endif
                @if(Route::has('admin.orders.index'))
                    <a href="{{ route('admin.orders.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.orders.*') ? 'bg-neutral-900 text-white font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
                        <span>Kelola Pesanan</span>
                    </a>
                @endif
            </nav>
        </div>

        <div class="p-3 border-t border-gray-200">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 text-sm text-gray-600 hover:text-neutral-900 hover:bg-gray-100 rounded-lg">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between">
            <div class="font-semibold text-base">@yield('title', 'Admin Panel')</div>
            <div class="flex items-center gap-2 text-sm">
                <span class="font-medium">{{ auth()->user()->name ?? 'Admin' }}</span>
                <span class="px-2 py-0.5 text-xs border border-gray-300 rounded bg-gray-50 uppercase">
                    {{ auth()->user()->role ?? 'admin' }}
                </span>
            </div>
        </header>

        <main class="flex-1">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Owner') - Kamaku</title>
</head>

<body>
    <header>
        <div>
            <strong>PORTAL OWNER (MODE PANTAU / READ-ONLY)</strong>
            <span> | Login sebagai: {{ auth()->user()->name ?? 'Owner' }}</span>
        </div>

        <nav>
            <a href="{{ route('owner.dashboard') }}">
                @if (request()->routeIs('owner.dashboard')) <strong>Dashboard Ringkasan</strong> @else Dashboard Ringkasan @endif
            </a> |
            <a href="{{ route('owner.reports') }}">
                @if (request()->routeIs('owner.reports')) <strong>Laporan Bisnis & Produksi</strong> @else Laporan Bisnis & Produksi @endif
            </a> |
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        </nav>
        <hr>
    </header>

    <main>
        @yield('content')
    </main>

    <footer>
        <hr>
        <small> Owner </small>
    </footer>
</body>

</html>
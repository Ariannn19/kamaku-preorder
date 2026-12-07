<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - KamaKu Pre-Order</title>
</head>

<body>
    <header>
        <nav aria-label="Navigasi Admin">
            <div>
                <a href="{{ route('admin.dashboard') }}">KamaKu Admin</a>
            </div>
            <ul>
                <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('admin.events.index') }}">Master Event</a></li>
                <li><a href="{{ route('admin.categories.index') }}">Kategori Tag</a></li>
            </ul>
            <div>
                <span>{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </div>
        </nav>
    </header>

    <main>
        @if (session('success'))
        <div role="status">
            <p>{{ session('success') }}</p>
        </div>
        @endif

        @if (session('error'))
        <div role="alert">
            <p>{{ session('error') }}</p>
        </div>
        @endif

        @yield('content')
    </main>
</body>

</html>

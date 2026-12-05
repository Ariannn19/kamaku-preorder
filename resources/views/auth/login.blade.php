<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — KamaKu Pre-Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-stone-50 text-stone-800 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
        <div class="px-8 pt-8 pb-4 text-center">
            <a href="{{ route('home') }}" class="text-2xl font-bold tracking-tight text-stone-900">
                KamaKu
            </a>
        </div>

        <!-- Navigasi Tab Terpadu (FR-01) -->
        <div class="grid grid-cols-2 border-b border-stone-200 px-8 text-sm font-medium">
            <a href="{{ route('login') }}"
                class="py-3 text-center border-b-2 border-stone-900 text-stone-900">
                Masuk
            </a>
            <a href="{{ route('register') }}"
                class="py-3 text-center border-b-2 border-transparent text-stone-500 hover:text-stone-800">
                Daftar Customer
            </a>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="p-8 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-stone-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    placeholder="nama@email.com"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700 mb-1">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                    placeholder="••••••••"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 transition">
                Masuk ke Akun
            </button>
        </form>
    </div>
</body>

</html>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Customer — KamaKu Pre-Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-stone-50 text-stone-800 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
        <div class="px-8 pt-8 pb-4 text-center">
            <a href="{{ route('home') }}" class="text-2xl font-bold tracking-tight text-stone-900">
                KamaKu
            </a>
            <p class="mt-1 text-sm text-stone-500">Buat akun Customer untuk memesan produk PO</p>
        </div>

        <!-- Navigasi Tab Terpadu (FR-01) -->
        <div class="grid grid-cols-2 border-b border-stone-200 px-8 text-sm font-medium">
            <a href="{{ route('login') }}"
                class="py-3 text-center border-b-2 border-transparent text-stone-500 hover:text-stone-800">
                Masuk
            </a>
            <a href="{{ route('register') }}"
                class="py-3 text-center border-b-2 border-stone-900 text-stone-900">
                Daftar Customer
            </a>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="p-8 space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-stone-700 mb-1">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                    placeholder="Nama sesuai penerima paket"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('name')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-stone-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                    placeholder="nama@email.com"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-stone-700 mb-1">Nomor WhatsApp / Telepon</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                    placeholder="081234567890"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('phone')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700 mb-1">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                    placeholder="Minimal 8 karakter"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
                @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-stone-700 mb-1">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    placeholder="Ulangi kata sandi"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 transition">
                Daftar Sekarang
            </button>
        </form>
    </div>
</body>

</html>
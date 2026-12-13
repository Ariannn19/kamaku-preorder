<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Customer | KamaKu Pre-Order</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500..700&family=Plus+Jakarta+Sans:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-kanvas p-4 font-sans text-tinta antialiased">
    <main class="w-full max-w-md border border-garis bg-white">
        <div class="px-8 pb-4 pt-8 text-center">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-serif text-3xl font-semibold text-tinta">KamaKu</a>
            <h1 class="mt-1 font-serif text-xl font-semibold text-tinta">Daftar Customer</h1>
            <p class="mt-1 text-sm text-badan">Buat akun Customer untuk memesan produk PO</p>
        </div>

        <nav aria-label="Pilih masuk atau daftar" class="grid grid-cols-2 border-b border-garis px-8 text-sm font-medium">
            <a href="{{ route('login') }}"
                class="flex min-h-11 items-center justify-center border-b-2 border-transparent text-badan hover:border-garis hover:text-tinta">
                Masuk
            </a>
            <a href="{{ route('register') }}" aria-current="page"
                class="flex min-h-11 items-center justify-center border-b-2 border-shibori font-semibold text-shibori">
                Daftar Customer
            </a>
        </nav>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4 p-8">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-tinta">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                    placeholder="Nama sesuai penerima paket"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                @error('name')
                <p id="name-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-tinta">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                    placeholder="nama@email.com"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                @error('email')
                <p id="email-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-1 block text-sm font-medium text-tinta">Nomor WhatsApp / Telepon</label>
                <input id="phone" name="phone" type="text" inputmode="tel" value="{{ old('phone') }}" required autocomplete="tel"
                    placeholder="081234567890"
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm tabular-nums text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                @error('phone')
                <p id="phone-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-tinta">Kata Sandi</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    aria-describedby="password-hint @error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                <p id="password-hint" class="mt-1 text-xs text-badan">Minimal 8 karakter.</p>
                @error('password')
                <p id="password-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-tinta">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                    placeholder="Ulangi kata sandi"
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
            </div>

            <button type="submit"
                class="flex min-h-11 w-full items-center justify-center bg-shibori px-4 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta">
                Daftar Sekarang
            </button>
        </form>
    </main>
</body>

</html>

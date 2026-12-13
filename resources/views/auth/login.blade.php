<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | KamaKu Pre-Order</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500..700&family=Plus+Jakarta+Sans:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-kanvas p-4 font-sans text-tinta antialiased">
    <main class="w-full max-w-md border border-garis bg-white">
        <div class="px-8 pb-4 pt-8 text-center">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-serif text-3xl font-semibold text-tinta">KamaKu</a>
            <h1 class="mt-1 font-serif text-xl font-semibold text-tinta">Masuk ke akun kamu</h1>
        </div>

        <nav aria-label="Pilih masuk atau daftar" class="grid grid-cols-2 border-b border-garis px-8 text-sm font-medium">
            <a href="{{ route('login') }}" aria-current="page"
                class="flex min-h-11 items-center justify-center border-b-2 border-shibori font-semibold text-shibori">
                Masuk
            </a>
            <a href="{{ route('register') }}"
                class="flex min-h-11 items-center justify-center border-b-2 border-transparent text-badan hover:border-garis hover:text-tinta">
                Daftar Customer
            </a>
        </nav>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5 p-8">
            @csrf

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-tinta">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    placeholder="nama@email.com"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                @error('email')
                <p id="email-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-tinta">Kata Sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    placeholder="Kata sandi akun kamu"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta placeholder:text-slate-500 focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                @error('password')
                <p id="password-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-badan">
                    <input type="checkbox" name="remember" class="h-4 w-4 accent-shibori">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit"
                class="flex min-h-11 w-full items-center justify-center bg-shibori px-4 text-sm font-semibold text-white hover:bg-shibori-tua active:bg-tinta">
                Masuk ke Akun
            </button>
        </form>
    </main>
</body>

</html>

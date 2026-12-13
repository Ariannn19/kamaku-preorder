@extends('layouts.app')

@section('title', 'Buku Alamat Pengiriman — KamaKu')
@section('description', 'Kelola daftar alamat pengiriman dan pilih alamat utama untuk pesanan pre-order KamaKu.')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-stone-200 pb-4">
        <div>
            <nav aria-label="Breadcrumb" class="text-xs text-stone-600">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-tinta hover:underline">Home</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('customer.orders.index') }}" class="hover:text-tinta hover:underline">Akun</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="font-medium text-tinta">Buku Alamat</li>
                </ol>
            </nav>
            <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Buku Alamat Pengiriman</h1>
            <p class="mt-1 text-sm text-stone-700">Masukkan 5 digit kode pos untuk mengisi provinsi, kota/kabupaten, dan kecamatan secara otomatis.</p>
        </div>

        <a href="{{ route('customer.checkout.index') }}" class="inline-flex min-h-10 items-center border border-stone-300 px-4 text-xs font-medium text-tinta hover:bg-stone-100">
            &larr; Kembali ke Checkout
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            <p class="font-medium">Periksa kembali isian alamat kamu:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div role="status" class="border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1.15fr_1fr]">
        {{-- Daftar Alamat Tersimpan --}}
        <section aria-labelledby="daftar-alamat-heading" class="space-y-4">
            <h2 id="daftar-alamat-heading" class="font-serif text-xl font-semibold text-tinta">
                Daftar Alamat Tersimpan ({{ $addresses->count() }})
            </h2>

            @forelse ($addresses as $addr)
                <article class="border {{ $addr->is_default ? 'border-sogan bg-kertas' : 'border-stone-200 bg-white' }} p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-medium text-tinta">{{ $addr->label_alamat }}</h3>
                                @if ($addr->is_default)
                                    <span class="border border-sogan bg-white px-2 py-0.5 text-[11px] font-medium text-sogan">Alamat Utama</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm font-medium text-tinta">{{ $addr->nama_penerima }} <span class="font-normal text-stone-600">({{ $addr->no_telepon }})</span></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if (! $addr->is_default)
                                <form method="POST" action="{{ route('customer.addresses.set-default', $addr) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="min-h-9 border border-sogan bg-white px-3 font-medium text-sogan hover:bg-sogan hover:text-white">
                                        Jadikan Utama
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('customer.addresses.index', array_filter(['edit' => $addr->id, 'from' => request('from')])) }}#form-alamat"
                               class="inline-flex min-h-9 items-center border border-stone-300 bg-white px-3 font-medium text-tinta hover:bg-stone-100">
                                Ubah
                            </a>

                            <form method="POST" action="{{ route('customer.addresses.destroy', $addr) }}"
                                  onsubmit="return confirm('Hapus alamat {{ $addr->label_alamat }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-9 border border-stone-300 bg-white px-3 font-medium text-red-800 hover:bg-red-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="mt-3 border-t border-stone-200 pt-3 text-xs leading-relaxed text-stone-700">
                        {{ $addr->alamat_rincian }}, Kel. {{ $addr->kelurahan_desa }}, Kec. {{ $addr->kecamatan }},
                        {{ $addr->kota_kabupaten }}, {{ $addr->provinsi }} <strong class="font-mono text-tinta">{{ $addr->kode_pos }}</strong>
                    </p>
                </article>
            @empty
                <div class="border border-stone-200 bg-white p-8 text-center">
                    <p class="font-serif text-lg font-semibold text-tinta">Belum ada alamat tersimpan</p>
                    <p class="mt-1 text-xs text-stone-600">Tambahkan alamat pengiriman pertamamu melalui formulir di samping.</p>
                </div>
            @endforelse
        </section>

        {{-- Form Tambah / Edit Alamat --}}
        <section id="form-alamat" aria-labelledby="form-alamat-heading" class="h-fit border border-stone-200 bg-white p-6">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 id="form-alamat-heading" class="font-serif text-xl font-semibold text-tinta">
                        {{ $editingAddress ? 'Ubah Alamat: ' . $editingAddress->label_alamat : 'Tambah Alamat Baru' }}
                    </h2>
                    <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-sogan"></span>
                </div>
                @if ($editingAddress)
                    <a href="{{ route('customer.addresses.index', array_filter(['from' => request('from')])) }}" class="text-xs text-stone-600 underline hover:text-tinta">
                        Batal Edit
                    </a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editingAddress ? route('customer.addresses.update', $editingAddress) : route('customer.addresses.store') }}"
                  class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                @if ($editingAddress)
                    @method('PUT')
                @endif
                <input type="hidden" name="from" value="{{ request('from') }}">

                <div>
                    <label for="label_alamat" class="block text-sm font-medium text-tinta">Label Alamat <span class="text-red-700">*</span></label>
                    <input id="label_alamat" name="label_alamat" type="text" required placeholder="Rumah / Kantor / Kos"
                           value="{{ old('label_alamat', $editingAddress?->label_alamat) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div>
                    <label for="nama_penerima" class="block text-sm font-medium text-tinta">Nama Penerima <span class="text-red-700">*</span></label>
                    <input id="nama_penerima" name="nama_penerima" type="text" required
                           value="{{ old('nama_penerima', $editingAddress?->nama_penerima ?? auth()->user()?->name) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div>
                    <label for="no_telepon" class="block text-sm font-medium text-tinta">Nomor Telepon / WA <span class="text-red-700">*</span></label>
                    <input id="no_telepon" name="no_telepon" type="tel" required placeholder="08xxxxxxxxxx"
                           value="{{ old('no_telepon', $editingAddress?->no_telepon) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div>
                    <label for="kode_pos" class="block text-sm font-medium text-tinta">Kode Pos <span class="text-red-700">*</span></label>
                    <input id="kode_pos" name="kode_pos" type="text" inputmode="numeric" required maxlength="5"
                           data-endpoint="{{ route('api.postal-code') }}"
                           placeholder="Contoh: 40135"
                           value="{{ old('kode_pos', $editingAddress?->kode_pos) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 font-mono text-sm text-tinta focus:border-sogan focus:outline-none">
                    <p id="postal-code-status" class="mt-1.5 text-xs text-stone-600">Ketik 5 digit kode pos untuk mengisi wilayah otomatis.</p>
                </div>

                <div>
                    <label for="provinsi" class="block text-sm font-medium text-tinta">Provinsi <span class="text-red-700">*</span></label>
                    <input id="provinsi" name="provinsi" type="text" required
                           value="{{ old('provinsi', $editingAddress?->provinsi) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div>
                    <label for="kota_kabupaten" class="block text-sm font-medium text-tinta">Kota / Kabupaten <span class="text-red-700">*</span></label>
                    <input id="kota_kabupaten" name="kota_kabupaten" type="text" required
                           value="{{ old('kota_kabupaten', $editingAddress?->kota_kabupaten) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div>
                    <label for="kecamatan" class="block text-sm font-medium text-tinta">Kecamatan <span class="text-red-700">*</span></label>
                    <input id="kecamatan" name="kecamatan" type="text" required
                           value="{{ old('kecamatan', $editingAddress?->kecamatan) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                </div>

                <div class="relative">
                    <label for="kelurahan_desa" class="block text-sm font-medium text-tinta">Kelurahan / Desa <span class="text-red-700">*</span></label>
                    <input id="kelurahan_desa" name="kelurahan_desa" type="text" required autocomplete="off"
                           placeholder="Pilih atau ketik kelurahan/desa"
                           value="{{ old('kelurahan_desa', $editingAddress?->kelurahan_desa) }}"
                           class="mt-1 min-h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta focus:border-sogan focus:outline-none">
                    <div id="postal-code-suggestions" class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-56 overflow-y-auto border border-stone-300 bg-white shadow-sm"></div>
                </div>

                <div class="sm:col-span-2">
                    <label for="alamat_rincian" class="block text-sm font-medium text-tinta">Detail Jalan, Nomor Rumah, RT/RW, Patokan <span class="text-red-700">*</span></label>
                    <textarea id="alamat_rincian" name="alamat_rincian" rows="3" required placeholder="Jl. Riau No. 114, RT 02/RW 05"
                              class="mt-1 w-full border border-stone-300 bg-white p-3 text-sm text-tinta focus:border-sogan focus:outline-none">{{ old('alamat_rincian', $editingAddress?->alamat_rincian) }}</textarea>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <input id="is_default" name="is_default" type="checkbox" value="1" class="h-4 w-4 accent-sogan"
                           {{ old('is_default', $editingAddress?->is_default) ? 'checked' : '' }}>
                    <label for="is_default" class="text-sm text-stone-700">Jadikan alamat utama pengiriman</label>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center bg-sogan px-5 text-sm font-medium text-white hover:opacity-95">
                        {{ $editingAddress ? 'Simpan Perubahan Alamat' : 'Simpan Alamat Baru' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/postal-code.js') }}" defer></script>
@endpush
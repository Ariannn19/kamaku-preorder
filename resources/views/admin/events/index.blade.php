@extends('admin.layouts.app')

@section('title', 'Master Event')

@section('content')
<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 mb-6 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Master Event Pre-Order</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola jadwal pameran dan ketersediaan pengambilan di lokasi (OTS).</p>
        </div>
        <a href="{{ route('admin.events.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
            <span>+</span>
            <span>Tambah Event</span>
        </a>
    </div>

    {{-- Kartu Daftar Event & Booth OTS --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-semibold">Daftar Event & Booth OTS</h2>

            {{-- Sesuaikan name="search" jika controller Arian memakai name="q" --}}
            <form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ request('search', request('q')) }}"
                       placeholder="Nama event atau lokasi booth..."
                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-64 focus:outline-none focus:border-neutral-900">
                <button type="submit"
                        class="border border-gray-300 hover:bg-gray-100 text-sm font-medium px-3.5 py-1.5 rounded-lg">
                    Cari
                </button>
                @if(request()->hasAny(['search', 'q']))
                    <a href="{{ route('admin.events.index') }}" class="text-xs text-gray-500 hover:underline px-1">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/70 text-xs font-medium text-gray-500">
                        <th class="py-3.5 px-6">Banner</th>
                        <th class="py-3.5 px-4">Nama Event</th>
                        <th class="py-3.5 px-4">Periode</th>
                        <th class="py-3.5 px-4">Lokasi Booth OTS</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($events as $event)
                        @php
                            $today = now()->startOfDay();
                            $mulai = \Carbon\Carbon::parse($event->tanggal_mulai)->startOfDay();
                            $akhir = \Carbon\Carbon::parse($event->tanggal_berakhir)->endOfDay();
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-3.5 px-6">
                                @if($event->banner_event)
                                    <img src="{{ asset('storage/' . $event->banner_event) }}"
                                         alt="{{ $event->nama_event }}"
                                         class="w-24 h-12 object-cover rounded-md border border-gray-200">
                                @else
                                    <span class="inline-block px-2.5 py-1 text-xs text-gray-400 bg-gray-50 border border-dashed border-gray-300 rounded">
                                        Tidak ada banner
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-neutral-900">{{ $event->nama_event }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    {{ $event->products_count ?? $event->products->count() }} produk terhubung
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-xs text-gray-700 whitespace-nowrap">
                                {{ $mulai->format('d M Y') }} – {{ $akhir->format('d M Y') }}
                            </td>

                            <td class="py-3.5 px-4 text-sm text-gray-700">
                                {{ $event->lokasi_booth_ots }}
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($today->between($mulai, $akhir))
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded bg-neutral-900 text-white">
                                        Aktif
                                    </span>
                                @elseif($today->lt($mulai))
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border border-neutral-900 bg-white text-neutral-900">
                                        Akan Datang
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded bg-gray-100 text-gray-500 border border-gray-200">
                                        Selesai
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.events.edit', $event) }}"
                                       class="px-3 py-1 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="inline"
                                          onsubmit="return confirm('Hapus event {{ $event->nama_event }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1 text-xs font-medium border border-gray-300 text-red-600 rounded-md hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-6 text-center text-sm text-gray-500">
                                Belum ada data event. Klik <strong>+ Tambah Event</strong> untuk membuat jadwal event baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($events, 'hasPages') && $events->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $events->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
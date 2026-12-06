@extends('admin.layouts.app')

@section('title', 'Master Event')

@section('content')
<section>
    <div>
        <h1>Master Event Pre-Order</h1>
        <a href="{{ route('admin.events.create') }}">+ Tambah Event</a>
    </div>

    <form method="GET" action="{{ route('admin.events.index') }}">
        <div>
            <label for="search">Cari Event</label>
            <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Nama event atau lokasi booth...">
            <button type="submit">Cari</button>
            @if ($search)
            <a href="{{ route('admin.events.index') }}">Reset</a>
            @endif
        </div>
    </form>
</section>

<section>
    <table>
        <thead>
            <tr>
                <th>Banner</th>
                <th>Nama Event</th>
                <th>Periode</th>
                <th>Lokasi Booth OTS</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
            <tr>
                <td>
                    @if ($event->banner_event)
                    <img src="{{ asset('storage/' . $event->banner_event) }}" alt="{{ $event->nama_event }}">
                    @else
                    <span>Tidak ada banner</span>
                    @endif
                </td>
                <td>
                    <strong>{{ $event->nama_event }}</strong>
                    <span>({{ $event->products_count }} produk)</span>
                </td>
                <td>
                    {{ $event->tanggal_mulai->format('d M Y') }} - {{ $event->tanggal_berakhir->format('d M Y') }}
                </td>
                <td>{{ $event->lokasi_booth_ots }}</td>
                <td>
                    @if ($event->is_active)
                    <span>Aktif</span>
                    @elseif (now()->lt($event->tanggal_mulai->startOfDay()))
                    <span>Akan Datang</span>
                    @else
                    <span>Selesai</span>
                    @endif
                </td>
                <td>
                    <div>
                        <a href="{{ route('admin.events.edit', $event) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Yakin ingin menghapus event ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6">Belum ada data event.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div>
        {{ $events->links() }}
    </div>
</section>
@endsection

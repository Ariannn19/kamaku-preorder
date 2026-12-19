<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventController extends Controller
{
    private const ACTIVE_ORDER_STATUSES = [
        'menunggu_pembayaran',
        'diproduksi',
        'siap_diambil',
        'dikirim',
    ];

    public function index(Request $request): View
    {
        $search = $request->query('search');

        $events = Event::query()
            ->withCount('products')
            ->withCount(['orders as active_orders_count' => function ($query): void {
                $query->whereIn('order_status', self::ACTIVE_ORDER_STATUSES);
            }])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_event', 'like', "%{$search}%")
                        ->orWhere('lokasi_booth_ots', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('tanggal_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('admin.events.index', compact('events', 'search'));
    }

    public function create(): View
    {
        return view('admin.events.create');
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_po_open'] = $request->has('is_po_open') ? $request->boolean('is_po_open') : true;

        if ($request->hasFile('banner_event')) {
            $validated['banner_event'] = $request->file('banner_event')
                ->store('events/banners', 'public');
        }

        Event::create($validated);

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Event berhasil ditambahkan.');
    }

    public function edit(Event $event): View
    {
        return view('admin.events.edit', compact('event'));
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_po_open'] = $request->has('is_po_open') ? $request->boolean('is_po_open') : $event->is_po_open;

        if ($request->boolean('hapus_banner') && $event->banner_event) {
            Storage::disk('public')->delete($event->banner_event);
            $validated['banner_event'] = null;
        }

        if ($request->hasFile('banner_event')) {
            if ($event->banner_event) {
                Storage::disk('public')->delete($event->banner_event);
            }

            $validated['banner_event'] = $request->file('banner_event')
                ->store('events/banners', 'public');
        }

        unset($validated['hapus_banner']);

        $event->update($validated);

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Data event berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $activeOrdersCount = $event->orders()
            ->whereIn('order_status', self::ACTIVE_ORDER_STATUSES)
            ->count();

        if ($activeOrdersCount > 0) {
            return redirect()
                ->route('admin.events.index')
                ->with('error', "Event {$event->nama_event} belum dapat diarsipkan karena masih memiliki {$activeOrdersCount} pesanan aktif. Nonaktifkan status PO terlebih dahulu jika ingin menutup pemesanan baru.");
        }

        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Event berhasil diarsipkan.');
    }
}

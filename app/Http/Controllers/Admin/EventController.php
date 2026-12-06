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
    public function index(Request $request): View
    {
        $search = $request->query('search');

        $events = Event::query()
            ->withCount('products')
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
        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Event berhasil dihapus (diarsipkan).');
    }
}

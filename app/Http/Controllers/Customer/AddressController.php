<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $addresses = UserAddress::where('user_id', $userId)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $editingAddress = null;
        if ($request->filled('edit')) {
            $editingAddress = UserAddress::where('user_id', $userId)
                ->find($request->integer('edit'));
        }

        return view('customer.addresses.index', compact('addresses', 'editingAddress'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $userId = $request->user()->id;
        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($validated, $userId, $isDefault): void {
            $hasExisting = UserAddress::where('user_id', $userId)->exists();

            if ($isDefault) {
                UserAddress::where('user_id', $userId)->update(['is_default' => false]);
            }

            UserAddress::create([
                ...$validated,
                'user_id' => $userId,
                'is_default' => $isDefault || ! $hasExisting,
            ]);
        });

        if ($request->input('from') === 'checkout') {
            return redirect()->route('customer.checkout.index')
                ->with('success', 'Alamat pengiriman baru berhasil disimpan.');
        }

        return redirect()->route('customer.addresses.index')
            ->with('success', 'Alamat pengiriman baru berhasil disimpan.');
    }

    public function update(Request $request, UserAddress $address): RedirectResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $validated = $this->validateAddress($request);
        $userId = $request->user()->id;
        $wantsDefault = $request->boolean('is_default');

        DB::transaction(function () use ($address, $validated, $userId, $wantsDefault): void {
            if ($wantsDefault) {
                UserAddress::where('user_id', $userId)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->update([
                ...$validated,
                'is_default' => $wantsDefault,
            ]);

            if (! UserAddress::where('user_id', $userId)->where('is_default', true)->exists()) {
                $fallback = UserAddress::where('user_id', $userId)->latest()->first();
                $fallback?->update(['is_default' => true]);
            }
        });

        if ($request->input('from') === 'checkout') {
            return redirect()->route('customer.checkout.index')
                ->with('success', 'Alamat pengiriman berhasil diperbarui.');
        }

        return redirect()->route('customer.addresses.index')
            ->with('success', 'Alamat pengiriman berhasil diperbarui.');
    }

    public function setDefault(Request $request, UserAddress $address): RedirectResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        DB::transaction(function () use ($request, $address): void {
            UserAddress::where('user_id', $request->user()->id)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Alamat utama pengiriman berhasil diubah.');
    }

    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        DB::transaction(function () use ($request, $address): void {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $nextDefault = UserAddress::where('user_id', $request->user()->id)
                    ->latest()
                    ->first();
                $nextDefault?->update(['is_default' => true]);
            }
        });

        return back()->with('success', 'Alamat pengiriman berhasil dihapus.');
    }

    private function validateAddress(Request $request): array
    {
        $validated = $request->validate([
            'label_alamat' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'rajaongkir_destination_id' => ['required', 'integer', 'min:1'],
            'kode_pos' => ['required', 'string', 'max:10'],
            'provinsi' => ['required', 'string', 'max:255'],
            'kota_kabupaten' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'kelurahan_desa' => ['required', 'string', 'max:255'],
            'alamat_rincian' => ['required', 'string'],
        ], [
            'rajaongkir_destination_id.required' => 'Pilih kelurahan atau kode pos dari daftar saran RajaOngkir agar ongkos kirim dapat dihitung otomatis.',
            'rajaongkir_destination_id.integer' => 'ID wilayah tujuan RajaOngkir tidak valid. Silakan pilih ulang dari daftar saran.',
            'rajaongkir_destination_id.min' => 'ID wilayah tujuan RajaOngkir tidak valid. Silakan pilih ulang dari daftar saran.',
        ]);

        $validated['rajaongkir_destination_id'] = (int) $validated['rajaongkir_destination_id'];

        return $validated;
    }
}

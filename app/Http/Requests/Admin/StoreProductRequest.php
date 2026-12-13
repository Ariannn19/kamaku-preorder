<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'event_id' => ['nullable', 'exists:events,id'],
            'nama_produk' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'narasi' => ['nullable', 'string'],
            'isi_paket' => ['nullable', 'string'],
            'estimasi_produksi' => ['nullable', 'string', 'max:255'],
            'foto_produk' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'size_chart' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tanggal_buka_po' => ['nullable', 'date'],
            'tanggal_tutup_po' => ['nullable', 'date', 'after_or_equal:tanggal_buka_po'],
            'maks_qty_per_order' => ['nullable', 'integer', 'min:1'],
            'status_katalog' => ['required', 'in:aktif,diarsipkan'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],

            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.warna' => ['required', 'string', 'max:50'],
            'variants.*.ukuran' => ['required', 'string', 'max:20'],
            'variants.*.kuota_po' => ['nullable', 'integer', 'min:1'],
            'variants.*.harga_normal' => ['required', 'numeric', 'min:0'],
            'variants.*.harga_diskon' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateEventDeadline($validator);
            $this->validateVariants($validator);
        });
    }

    private function validateEventDeadline($validator): void
    {
        if (! $this->filled('event_id') || ! $this->filled('tanggal_tutup_po')) {
            return;
        }

        $event = Event::find($this->input('event_id'));
        if (! $event || ! $event->tanggal_berakhir) {
            return;
        }

        $tutupPo = Carbon::parse($this->input('tanggal_tutup_po'), 'Asia/Jakarta');
        $akhirEvent = $event->tanggal_berakhir->copy()->endOfDay();

        if ($tutupPo->gt($akhirEvent)) {
            $validator->errors()->add(
                'tanggal_tutup_po',
                'Tanggal tutup PO tidak boleh melebihi tanggal berakhir event ('.$akhirEvent->format('d M Y').').'
            );
        }
    }

    private function validateVariants($validator): void
    {
        $seenCombinations = [];

        foreach ($this->input('variants', []) as $index => $variant) {
            $warna = strtolower(trim($variant['warna'] ?? ''));
            $ukuran = strtolower(trim($variant['ukuran'] ?? ''));
            $comboKey = $warna.'|'.$ukuran;

            if ($warna !== '' && $ukuran !== '') {
                if (in_array($comboKey, $seenCombinations, true)) {
                    $validator->errors()->add(
                        "variants.$index.ukuran",
                        'Kombinasi warna dan ukuran tidak boleh duplikat dalam satu katalog.'
                    );
                }
                $seenCombinations[] = $comboKey;
            }

            $hargaNormal = (float) ($variant['harga_normal'] ?? 0);
            $hargaDiskon = $variant['harga_diskon'] ?? null;

            if ($hargaDiskon !== null && $hargaDiskon !== '' && (float) $hargaDiskon >= $hargaNormal) {
                $validator->errors()->add(
                    "variants.$index.harga_diskon",
                    'Harga diskon harus lebih kecil daripada harga normal (BR-04).'
                );
            }

            if (! empty($variant['id']) && isset($variant['kuota_po']) && $variant['kuota_po'] !== '') {
                $existing = ProductVariant::find($variant['id']);
                if ($existing && (int) $variant['kuota_po'] < $existing->kuota_terpakai) {
                    $validator->errors()->add(
                        "variants.$index.kuota_po",
                        "Kuota PO tidak boleh lebih kecil dari kuota yang sudah terpakai ({$existing->kuota_terpakai})."
                    );
                }
            }
        }
    }
}

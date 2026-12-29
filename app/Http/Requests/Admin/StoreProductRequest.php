<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id' => ['nullable', Rule::exists('events', 'id')->whereNull('deleted_at')],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['exists:categories,id'],

            'nama_produk' => ['required', 'string', 'max:200'],
            'narasi' => ['nullable', 'string'],
            'isi_paket' => ['nullable', 'string'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'estimasi_produksi' => ['nullable', 'string', 'max:100'],
            'foto_produk' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'size_chart' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'ikuti_jadwal_event' => ['nullable', 'boolean'],
            'tanggal_buka_po' => ['nullable', 'date'],
            'tanggal_tutup_po' => [
                'nullable',
                'date',
                Rule::when($this->filled('tanggal_buka_po'), 'after_or_equal:tanggal_buka_po'),
            ],
            'is_po_open' => ['nullable', 'boolean'],
            'status_katalog' => ['nullable', 'in:aktif,diarsipkan'],

            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.nama_varian' => ['required', 'string', 'max:80'],
            'variants.*.foto_varian' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'variants.*.details' => ['required', 'array', 'min:1'],
            'variants.*.details.*.id' => ['nullable', 'integer', 'exists:product_variant_details,id'],
            'variants.*.details.*.spesifikasi' => ['required', 'string', 'max:80'],
            'variants.*.details.*.harga_asli' => ['required', 'integer', 'min:1'],
            'variants.*.details.*.harga_promo' => ['nullable', 'integer', 'min:1'],
            'variants.*.details.*.berat_gram' => ['required', 'integer', 'min:1'],
            'variants.*.details.*.is_unlimited' => ['nullable', 'boolean'],
            'variants.*.details.*.sisa_quantity' => ['nullable', 'integer', 'min:0'],
            'variants.*.details.*.terpakai_awal' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'categories.required' => 'Pilih minimal satu kategori produk.',
            'variants.required' => 'Tambahkan minimal satu variant produk.',
            'variants.*.details.required' => 'Setiap variant wajib memiliki minimal satu detail.',
            'variants.*.details.*.berat_gram.min' => 'Berat minimal 1 gram untuk perhitungan ongkos kirim.',
            'variants.*.details.*.sisa_quantity.min' => 'Sisa stok minimal 0.',
            'tanggal_tutup_po.after_or_equal' => 'Tanggal tutup PO tidak boleh lebih awal dari tanggal buka PO.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateEventScheduleBounds($validator);

            foreach ($this->input('variants', []) as $vIndex => $variant) {
                $seenSpecs = [];

                foreach ($variant['details'] ?? [] as $dIndex => $detail) {
                    $this->validateDetailRow($validator, $vIndex, $dIndex, $detail, $seenSpecs);
                }
            }
        });
    }

    private function validateDetailRow(
        Validator $validator,
        int|string $vIndex,
        int|string $dIndex,
        array $detail,
        array &$seenSpecs
    ): void {
        $prefix = "variants.{$vIndex}.details.{$dIndex}";

        $specKey = mb_strtolower(trim((string) ($detail['spesifikasi'] ?? '')));
        if ($specKey !== '' && isset($seenSpecs[$specKey])) {
            $validator->errors()->add("{$prefix}.spesifikasi", 'Spesifikasi tidak boleh ganda dalam satu variant.');
        }
        $seenSpecs[$specKey] = true;

        $hargaAsli = (int) ($detail['harga_asli'] ?? 0);
        $hargaPromo = $detail['harga_promo'] ?? null;
        if ($hargaPromo !== null && $hargaPromo !== '' && (int) $hargaPromo >= $hargaAsli) {
            $validator->errors()->add("{$prefix}.harga_promo", 'Harga promo harus lebih kecil dari harga asli.');
        }

        $isUnlimited = filter_var($detail['is_unlimited'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $sisa = $detail['sisa_quantity'] ?? null;
        if (! $isUnlimited && ($sisa === null || $sisa === '')) {
            $validator->errors()->add(
                "{$prefix}.sisa_quantity",
                'Isi jumlah sisa stok (minimal 0) atau centang Tanpa Batas.'
            );
        }
    }

    private function validateEventScheduleBounds(Validator $validator): void
    {
        $eventId = $this->input('event_id');
        if (empty($eventId) || $this->boolean('ikuti_jadwal_event')) {
            return;
        }

        $tutupPoRaw = $this->input('tanggal_tutup_po');
        if ($tutupPoRaw === null || $tutupPoRaw === '') {
            return;
        }

        $event = Event::find((int) $eventId);
        if (! $event || ! $event->tanggal_berakhir) {
            return;
        }

        try {
            $tutupPo = Carbon::parse($tutupPoRaw);
        } catch (\Throwable) {
            return;
        }

        if ($tutupPo->greaterThan($event->tanggal_berakhir)) {
            $batasLabel = $event->tanggal_berakhir->format('d M Y H:i');
            $validator->errors()->add(
                'tanggal_tutup_po',
                "Tanggal tutup PO tidak boleh melewati waktu berakhir event ({$batasLabel} WIB)."
            );
        }
    }
}

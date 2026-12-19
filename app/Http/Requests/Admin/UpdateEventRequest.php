<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];
        $mulai = $this->input('tanggal_mulai');
        $berakhir = $this->input('tanggal_berakhir');

        if (is_string($mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai)) {
            $updates['tanggal_mulai'] = $mulai.' 00:00:00';
        }

        if (is_string($berakhir) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $berakhir)) {
            $updates['tanggal_berakhir'] = $berakhir.' 23:59:59';
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'nama_event' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi_booth_ots' => ['required', 'string', 'max:255'],
            'banner_event' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_banner' => ['nullable', 'boolean'],
            'is_po_open' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_berakhir.after_or_equal' => 'Waktu berakhir tidak boleh lebih awal dari waktu mulai.',
            'banner_event.image' => 'File banner harus berupa gambar (JPG, PNG, atau WEBP).',
            'banner_event.max' => 'Ukuran banner maksimal 2 MB.',
        ];
    }
}

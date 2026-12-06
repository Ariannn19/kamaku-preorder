<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.',
            'banner_event.image' => 'File banner harus berupa gambar (JPG, PNG, atau WEBP).',
            'banner_event.max' => 'Ukuran banner maksimal 2 MB.',
        ];
    }
}

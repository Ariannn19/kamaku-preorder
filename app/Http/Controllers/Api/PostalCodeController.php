<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostalCodeController extends Controller
{
    /**
     * Data referensi kelurahan/desa -> kode pos (fokus Bandung Raya, Jabodetabek, & kota besar Jawa).
     */
    private const POSTAL_DIRECTORY = [
        // Kota Bandung & Kabupaten Bandung
        'cihapit' => ['kode_pos' => '40114', 'kecamatan' => 'Bandung Wetan', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'tamansari' => ['kode_pos' => '40116', 'kecamatan' => 'Bandung Wetan', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'citarum' => ['kode_pos' => '40115', 'kecamatan' => 'Bandung Wetan', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'braga' => ['kode_pos' => '40111', 'kecamatan' => 'Sumur Bandung', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'merdeka' => ['kode_pos' => '40113', 'kecamatan' => 'Sumur Bandung', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'babakan ciamis' => ['kode_pos' => '40117', 'kecamatan' => 'Sumur Bandung', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'kebon pisang' => ['kode_pos' => '40112', 'kecamatan' => 'Sumur Bandung', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'dago' => ['kode_pos' => '40135', 'kecamatan' => 'Coblong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'lebakgede' => ['kode_pos' => '40132', 'kecamatan' => 'Coblong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sadang serang' => ['kode_pos' => '40133', 'kecamatan' => 'Coblong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sekeloa' => ['kode_pos' => '40134', 'kecamatan' => 'Coblong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'cipaganti' => ['kode_pos' => '40131', 'kecamatan' => 'Coblong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'hegarmanah' => ['kode_pos' => '40141', 'kecamatan' => 'Cidadap', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'ciumbuleuit' => ['kode_pos' => '40142', 'kecamatan' => 'Cidadap', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'ledeng' => ['kode_pos' => '40143', 'kecamatan' => 'Cidadap', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'gegerkalong' => ['kode_pos' => '40153', 'kecamatan' => 'Sukasari', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'isola' => ['kode_pos' => '40154', 'kecamatan' => 'Sukasari', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sarijadi' => ['kode_pos' => '40151', 'kecamatan' => 'Sukasari', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sukarasa' => ['kode_pos' => '40152', 'kecamatan' => 'Sukasari', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'pasteur' => ['kode_pos' => '40161', 'kecamatan' => 'Sukajadi', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'cipedes' => ['kode_pos' => '40162', 'kecamatan' => 'Sukajadi', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sukagalih' => ['kode_pos' => '40163', 'kecamatan' => 'Sukajadi', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'sukabungah' => ['kode_pos' => '40162', 'kecamatan' => 'Sukajadi', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'antapani kidul' => ['kode_pos' => '40291', 'kecamatan' => 'Antapani', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'antapani kulon' => ['kode_pos' => '40291', 'kecamatan' => 'Antapani', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'antapani tengah' => ['kode_pos' => '40291', 'kecamatan' => 'Antapani', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'antapani wetan' => ['kode_pos' => '40291', 'kecamatan' => 'Antapani', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'turangga' => ['kode_pos' => '40264', 'kecamatan' => 'Lengkong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'burangrang' => ['kode_pos' => '40262', 'kecamatan' => 'Lengkong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'cikawao' => ['kode_pos' => '40261', 'kecamatan' => 'Lengkong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'malabar' => ['kode_pos' => '40262', 'kecamatan' => 'Lengkong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'buahbatu' => ['kode_pos' => '40265', 'kecamatan' => 'Lengkong', 'kota_kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat'],
        'margahayu tengah' => ['kode_pos' => '40225', 'kecamatan' => 'Margahayu', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'margahayu selatan' => ['kode_pos' => '40226', 'kecamatan' => 'Margahayu', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'sayati' => ['kode_pos' => '40228', 'kecamatan' => 'Margahayu', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'sukamenak' => ['kode_pos' => '40227', 'kecamatan' => 'Margahayu', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'sulaeman' => ['kode_pos' => '40229', 'kecamatan' => 'Margahayu', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'cipagalo' => ['kode_pos' => '40287', 'kecamatan' => 'Bojongsoang', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'lengkong' => ['kode_pos' => '40287', 'kecamatan' => 'Bojongsoang', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'buahbatu bojongsoang' => ['kode_pos' => '40287', 'kecamatan' => 'Bojongsoang', 'kota_kabupaten' => 'Kabupaten Bandung', 'provinsi' => 'Jawa Barat'],
        'cibeureum' => ['kode_pos' => '40535', 'kecamatan' => 'Cimahi Selatan', 'kota_kabupaten' => 'Kota Cimahi', 'provinsi' => 'Jawa Barat'],
        'leuwigajah' => ['kode_pos' => '40532', 'kecamatan' => 'Cimahi Selatan', 'kota_kabupaten' => 'Kota Cimahi', 'provinsi' => 'Jawa Barat'],
        'baros' => ['kode_pos' => '40521', 'kecamatan' => 'Cimahi Tengah', 'kota_kabupaten' => 'Kota Cimahi', 'provinsi' => 'Jawa Barat'],
        'citeureup' => ['kode_pos' => '40512', 'kecamatan' => 'Cimahi Utara', 'kota_kabupaten' => 'Kota Cimahi', 'provinsi' => 'Jawa Barat'],

        // Jakarta & Sekitarnya
        'menteng' => ['kode_pos' => '10310', 'kecamatan' => 'Menteng', 'kota_kabupaten' => 'Kota Jakarta Pusat', 'provinsi' => 'DKI Jakarta'],
        'gondangdia' => ['kode_pos' => '10350', 'kecamatan' => 'Menteng', 'kota_kabupaten' => 'Kota Jakarta Pusat', 'provinsi' => 'DKI Jakarta'],
        'cikini' => ['kode_pos' => '10330', 'kecamatan' => 'Menteng', 'kota_kabupaten' => 'Kota Jakarta Pusat', 'provinsi' => 'DKI Jakarta'],
        'senayan' => ['kode_pos' => '12190', 'kecamatan' => 'Kebayoran Baru', 'kota_kabupaten' => 'Kota Jakarta Selatan', 'provinsi' => 'DKI Jakarta'],
        'melawai' => ['kode_pos' => '12160', 'kecamatan' => 'Kebayoran Baru', 'kota_kabupaten' => 'Kota Jakarta Selatan', 'provinsi' => 'DKI Jakarta'],
        'cipete selatan' => ['kode_pos' => '12410', 'kecamatan' => 'Cilandak', 'kota_kabupaten' => 'Kota Jakarta Selatan', 'provinsi' => 'DKI Jakarta'],
        'kemang' => ['kode_pos' => '12730', 'kecamatan' => 'Mampang Prapatan', 'kota_kabupaten' => 'Kota Jakarta Selatan', 'provinsi' => 'DKI Jakarta'],
        'tebet barat' => ['kode_pos' => '12810', 'kecamatan' => 'Tebet', 'kota_kabupaten' => 'Kota Jakarta Selatan', 'provinsi' => 'DKI Jakarta'],
        'kelapa gading timur' => ['kode_pos' => '14240', 'kecamatan' => 'Kelapa Gading', 'kota_kabupaten' => 'Kota Jakarta Utara', 'provinsi' => 'DKI Jakarta'],
        'rawamangun' => ['kode_pos' => '13220', 'kecamatan' => 'Pulo Gadung', 'kota_kabupaten' => 'Kota Jakarta Timur', 'provinsi' => 'DKI Jakarta'],
        'tomang' => ['kode_pos' => '11440', 'kecamatan' => 'Grogol Petamburan', 'kota_kabupaten' => 'Kota Jakarta Barat', 'provinsi' => 'DKI Jakarta'],

        // Yogyakarta, Semarang, Surabaya
        'gondokusuman' => ['kode_pos' => '55221', 'kecamatan' => 'Gondokusuman', 'kota_kabupaten' => 'Kota Yogyakarta', 'provinsi' => 'DI Yogyakarta'],
        'kotabaru' => ['kode_pos' => '55224', 'kecamatan' => 'Gondokusuman', 'kota_kabupaten' => 'Kota Yogyakarta', 'provinsi' => 'DI Yogyakarta'],
        'patehan' => ['kode_pos' => '55133', 'kecamatan' => 'Kraton', 'kota_kabupaten' => 'Kota Yogyakarta', 'provinsi' => 'DI Yogyakarta'],
        'pleburan' => ['kode_pos' => '50241', 'kecamatan' => 'Semarang Selatan', 'kota_kabupaten' => 'Kota Semarang', 'provinsi' => 'Jawa Tengah'],
        'gubeng' => ['kode_pos' => '60281', 'kecamatan' => 'Gubeng', 'kota_kabupaten' => 'Kota Surabaya', 'provinsi' => 'Jawa Timur'],
        'ketabang' => ['kode_pos' => '60272', 'kecamatan' => 'Genteng', 'kota_kabupaten' => 'Kota Surabaya', 'provinsi' => 'Jawa Timur'],
    ];

    /**
     * GET /api/postal-code?kelurahan=...&kecamatan=...&kota=...
     */
    public function lookup(Request $request): JsonResponse
    {
        $kelurahan = mb_strtolower(trim((string) $request->query('kelurahan', '')));
        $kecamatan = mb_strtolower(trim((string) $request->query('kecamatan', '')));
        $kota = mb_strtolower(trim((string) $request->query('kota', '')));

        if (mb_strlen($kelurahan) < 3) {
            return response()->json([
                'found' => false,
                'message' => 'Masukkan minimal 3 karakter nama kelurahan atau desa.',
                'suggestions' => [],
            ]);
        }

        // 1. Pencocokan persis (exact match) berdasarkan kelurahan (+ filter kecamatan/kota bila diisi)
        if (isset(self::POSTAL_DIRECTORY[$kelurahan])) {
            $match = self::POSTAL_DIRECTORY[$kelurahan];

            return response()->json([
                'found' => true,
                'kelurahan_desa' => ucwords($kelurahan),
                'kode_pos' => $match['kode_pos'],
                'kecamatan' => $match['kecamatan'],
                'kota_kabupaten' => $match['kota_kabupaten'],
                'provinsi' => $match['provinsi'],
                'suggestions' => [[
                    'kelurahan_desa' => ucwords($kelurahan),
                    ...$match,
                ]],
            ]);
        }

        // 2. Pencocokan parsial (autocomplete / saran kelurahan terdekat)
        $suggestions = [];
        foreach (self::POSTAL_DIRECTORY as $name => $info) {
            $matchKelurahan = str_contains($name, $kelurahan);
            $matchKecamatan = $kecamatan === '' || str_contains(mb_strtolower($info['kecamatan']), $kecamatan);
            $matchKota = $kota === '' || str_contains(mb_strtolower($info['kota_kabupaten']), $kota);

            if ($matchKelurahan && $matchKecamatan && $matchKota) {
                $suggestions[] = [
                    'kelurahan_desa' => ucwords($name),
                    ...$info,
                ];
            }
        }

        if (count($suggestions) === 1) {
            $single = $suggestions[0];

            return response()->json([
                'found' => true,
                'kelurahan_desa' => $single['kelurahan_desa'],
                'kode_pos' => $single['kode_pos'],
                'kecamatan' => $single['kecamatan'],
                'kota_kabupaten' => $single['kota_kabupaten'],
                'provinsi' => $single['provinsi'],
                'suggestions' => $suggestions,
            ]);
        }

        if (count($suggestions) > 1) {
            return response()->json([
                'found' => false,
                'message' => 'Pilih salah satu kelurahan dari daftar saran untuk mengisi kode pos.',
                'suggestions' => array_slice($suggestions, 0, 8),
            ]);
        }

        return response()->json([
            'found' => false,
            'message' => 'Kode pos tidak ditemukan otomatis. Silakan isi kode pos 5 digit secara manual.',
            'suggestions' => [],
        ]);
    }
}
<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RajaOngkirService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.rajaongkir.base_url'), '/');
        $this->apiKey = (string) config('services.rajaongkir.key');
    }

    private function client(): PendingRequest
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('RAJAONGKIR_API_KEY belum dikonfigurasi di .env.');
        }

        return Http::baseUrl($this->baseUrl)
            ->withHeaders(['key' => $this->apiKey])
            ->acceptJson()
            ->timeout(10);
    }

    /**
     * Cari wilayah tujuan sampai level kelurahan/kode pos.
     */
    public function searchDestination(string $keyword, int $limit = 10, int $offset = 0): array
    {
        $search = trim($keyword);
        if (mb_strlen($search) < 3) {
            return [];
        }

        $cacheKey = 'rajaongkir:dest:' . md5(strtolower($search) . ":{$limit}:{$offset}");

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($search, $limit, $offset) {
            $response = $this->client()->get('destination/domestic-destination', [
                'search' => $search,
                'limit' => $limit,
                'offset' => $offset,
            ]);

            if (
                $response->status() === 404
                || str_contains(strtolower((string) $response->json('meta.message')), 'not found')
            ) {
                return [];
            }

            if ($response->failed()) {
                throw new RuntimeException(
                    'Gagal mencari wilayah tujuan RajaOngkir: ' . ($response->json('meta.message') ?? $response->status())
                );
            }

            return $response->json('data', []);
        });
    }

    /**
     * Hitung daftar opsi layanan ongkos kirim, dinormalisasi & diurutkan dari termurah.
     */
    public function calculateCost(
        int $destinationId,
        int $totalBeratGram,
        ?string $courier = null,
        bool $filterRelevantOnly = true
    ): array {
        $originId = (int) config('services.rajaongkir.origin_id');
        if ($originId <= 0) {
            throw new RuntimeException('RAJAONGKIR_ORIGIN_ID belum dikonfigurasi di .env.');
        }

        $weight = max(1, $totalBeratGram);
        $couriers = strtolower(str_replace(
            [',', ' '],
            [':', ''],
            $courier ?: (string) config('services.rajaongkir.couriers', 'jne:jnt:tiki:pos')
        ));

        $cacheKey = "rajaongkir:cost:{$originId}:{$destinationId}:{$weight}:" . md5($couriers);

        $raw = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($originId, $destinationId, $weight, $couriers) {
            $response = $this->client()
                ->asForm()
                ->post('calculate/domestic-cost', [
                    'origin' => $originId,
                    'destination' => $destinationId,
                    'weight' => $weight,
                    'courier' => $couriers,
                ]);

            if (
                $response->status() === 404
                || str_contains(strtolower((string) $response->json('meta.message')), 'not found')
            ) {
                return [];
            }

            if ($response->failed()) {
                throw new RuntimeException(
                    'Gagal menghitung ongkir RajaOngkir: ' . ($response->json('meta.message') ?? $response->status())
                );
            }

            return $response->json('data', []);
        });

        $options = collect($raw)
            ->map(function (array $item) {
                $code = strtoupper(trim((string) ($item['code'] ?? '')));
                $service = trim((string) ($item['service'] ?? ''));
                $etd = trim((string) ($item['etd'] ?? ''));
                $description = trim((string) ($item['description'] ?? ''));

                return [
                    'code' => mb_substr($code, 0, 30),                   // masuk orders.kurir (VARCHAR 30)
                    'name' => (string) ($item['name'] ?? $code),
                    'service' => mb_substr($service, 0, 50),             // masuk orders.layanan_kurir (VARCHAR 50)
                    'description' => ctype_digit($description) ? null : ($description ?: null),
                    'cost' => (int) ($item['cost'] ?? 0),                // masuk orders.ongkos_kirim (integer IDR)
                    'etd' => $etd !== '' ? mb_substr($etd, 0, 30) : null, // masuk orders.estimasi_pengiriman (VARCHAR 30)
                ];
            })
            ->filter(fn (array $item) => $item['cost'] > 0 && $item['code'] !== '' && $item['service'] !== '');

        if ($filterRelevantOnly) {
            $options = $options->reject(function (array $item) {
                $serviceUpper = strtoupper($item['service']);

                return str_starts_with($serviceUpper, 'JTR<')
                    || str_starts_with($serviceUpper, 'JTR>')
                    || str_contains($serviceUpper, 'DANGEROUS GOODS')
                    || str_contains($serviceUpper, 'VALUABLE GOODS');
            });
        }

        return $options->sortBy('cost')->values()->all();
    }

    /**
     * Validasi & ambil ulang 1 opsi ongkir di server saat proses checkout (anti-tampering harga).
     */
    public function resolveSelectedService(
        int $destinationId,
        int $totalBeratGram,
        string $courierCode,
        string $serviceName
    ): ?array {
        $codeTarget = strtoupper(trim($courierCode));
        $serviceTarget = strtoupper(trim($serviceName));

        $options = $this->calculateCost($destinationId, $totalBeratGram, strtolower($codeTarget), false);

        foreach ($options as $option) {
            if ($option['code'] === $codeTarget && strtoupper($option['service']) === $serviceTarget) {
                return $option;
            }
        }

        return null;
    }
}
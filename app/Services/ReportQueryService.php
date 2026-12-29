<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportQueryService
{
    public const OWNER_TABS = ['sales', 'production', 'fulfillment'];

    public const ADMIN_TABS = ['production', 'fulfillment'];

    public const VALID_PAYMENT_STATUSES = ['pending', 'settlement', 'expire', 'cancel', 'deny'];

    public const VALID_ORDER_STATUSES = [
        'menunggu_pembayaran',
        'diproduksi',
        'siap_diambil',
        'dikirim',
        'selesai',
        'dibatalkan',
    ];

    public const VALID_FULFILLMENT_METHODS = ['ekspedisi', 'ots_event'];

    public const VALID_DATE_BY = ['created_at', 'paid_at'];

    private const FALLBACK_PAYMENT_METHOD_LABELS = [
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer VA',
        'bank_transfer:bca' => 'BCA Virtual Account',
        'bank_transfer:bni' => 'BNI Virtual Account',
        'bank_transfer:bri' => 'BRI Virtual Account',
        'bank_transfer:permata' => 'Permata Virtual Account',
        'bank_transfer:cimb' => 'CIMB Niaga Virtual Account',
        'bank_transfer:mandiri' => 'Mandiri Virtual Account',
        'echannel' => 'Mandiri Bill Payment',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'cstore' => 'Gerai Retail',
        'cstore:alfamart' => 'Alfamart',
        'cstore:indomaret' => 'Indomaret',
        'credit_card' => 'Kartu Kredit',
    ];

    public static function paymentStatusLabels(): array
    {
        return [
            'pending' => 'Menunggu Pembayaran',
            'settlement' => 'Lunas',
            'expire' => 'Kedaluwarsa',
            'cancel' => 'Dibatalkan',
            'deny' => 'Ditolak',
        ];
    }

    public static function orderStatusLabels(): array
    {
        return [
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'diproduksi' => 'Diproduksi',
            'siap_diambil' => 'Siap Diambil',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
    }

    public static function fulfillmentMethodLabels(): array
    {
        return [
            'ekspedisi' => 'Kirim Ekspedisi',
            'ots_event' => 'Ambil di Booth OTS',
        ];
    }

    public static function formatPaymentMethod(?string $method): string
    {
        $normalized = strtolower(trim((string) $method));
        if ($normalized === '') {
            return '-';
        }

        // Prioritaskan label dari config/midtrans.php sebagai satu sumber kebenaran
        $configuredMethods = config('midtrans.payment_methods', []);
        $configuredLabel = is_array($configuredMethods)
            ? ($configuredMethods[$normalized]['label'] ?? null)
            : null;

        if (is_string($configuredLabel) && trim($configuredLabel) !== '') {
            return trim($configuredLabel);
        }

        if (isset(self::FALLBACK_PAYMENT_METHOD_LABELS[$normalized])) {
            return self::FALLBACK_PAYMENT_METHOD_LABELS[$normalized];
        }

        if (! str_contains($normalized, ':')) {
            return ucwords(str_replace('_', ' ', $normalized));
        }

        [$type, $channel] = array_map('trim', explode(':', $normalized, 2));

        return self::formatCompoundPaymentMethod($type, $channel);
    }

    private static function formatCompoundPaymentMethod(string $type, string $channel): string
    {
        if ($type === '' && $channel === '') {
            return '-';
        }

        if ($channel === '') {
            return self::FALLBACK_PAYMENT_METHOD_LABELS[$type] ?? ucwords(str_replace('_', ' ', $type));
        }

        if ($type === '') {
            return self::FALLBACK_PAYMENT_METHOD_LABELS[$channel] ?? ucwords(str_replace('_', ' ', $channel));
        }

        if ($type === 'bank_transfer') {
            $bankName = strlen($channel) <= 4
                ? strtoupper($channel)
                : ucwords(str_replace('_', ' ', $channel));

            return "{$bankName} Virtual Account";
        }

        if ($type === 'cstore') {
            return ucwords(str_replace('_', ' ', $channel));
        }

        $typeLabel = self::FALLBACK_PAYMENT_METHOD_LABELS[$type] ?? ucwords(str_replace('_', ' ', $type));
        $channelLabel = self::FALLBACK_PAYMENT_METHOD_LABELS[$channel] ?? ucwords(str_replace('_', ' ', $channel));

        return "{$typeLabel} ({$channelLabel})";
    }

    public static function formatEventLabel(?Event $event, bool $includeBooth = false): string
    {
        if (! $event) {
            return 'PO General';
        }

        $name = $event->nama_event.($event->trashed() ? ' (Diarsipkan)' : '');

        if ($includeBooth && $event->lokasi_booth_ots) {
            return "{$name} ({$event->lokasi_booth_ots})";
        }

        return $name;
    }

    public function buildFilteredOrderQuery(Request $request): Builder
    {
        $query = Order::query();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('orders.kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('orders.snapshot_nama_penerima', 'like', "%{$search}%")
                    ->orWhere('orders.nomor_resi', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('event_id')) {
            $eventId = (string) $request->query('event_id');

            if ($eventId === 'non_event') {
                $query->whereNull('orders.event_id');
            } elseif (ctype_digit($eventId)) {
                $query->where('orders.event_id', (int) $eventId);
            }
        }

        if ($request->filled('category_id')) {
            $categoryIds = collect((array) $request->query('category_id'))
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if ($categoryIds !== []) {
                $query->whereExists(function ($sub) use ($categoryIds): void {
                    $sub->select(DB::raw(1))
                        ->from('order_items')
                        ->join('category_product', 'category_product.product_id', '=', 'order_items.product_id')
                        ->whereColumn('order_items.order_id', 'orders.id')
                        ->whereIn('category_product.category_id', $categoryIds);
                });
            }
        }

        $metode = (string) $request->query('metode_pemenuhan', '');
        if (in_array($metode, self::VALID_FULFILLMENT_METHODS, true)) {
            $query->where('orders.metode_pemenuhan', $metode);
        }

        $paymentStatus = (string) $request->query('payment_status', '');
        if (in_array($paymentStatus, self::VALID_PAYMENT_STATUSES, true)) {
            $query->where('orders.payment_status', $paymentStatus);
        }

        $orderStatus = (string) $request->query('order_status', '');
        if (in_array($orderStatus, self::VALID_ORDER_STATUSES, true)) {
            $query->where('orders.order_status', $orderStatus);
        } elseif ($request->boolean('exclude_cancelled')) {
            $query->where('orders.order_status', '!=', 'dibatalkan');
        }

        $dateBy = $this->resolveDateBy($request);
        $dateFrom = $this->parseDateParam((string) $request->query('date_from', ''));
        $dateTo = $this->parseDateParam((string) $request->query('date_to', ''));

        if ($dateFrom !== null) {
            $from = $dateFrom->copy()->startOfDay()->toDateTimeString();
            if ($dateBy === 'paid_at') {
                $query->whereRaw('COALESCE(orders.paid_at, orders.created_at) >= ?', [$from]);
            } else {
                $query->where('orders.created_at', '>=', $from);
            }
        }

        if ($dateTo !== null) {
            $to = $dateTo->copy()->endOfDay()->toDateTimeString();
            if ($dateBy === 'paid_at') {
                $query->whereRaw('COALESCE(orders.paid_at, orders.created_at) <= ?', [$to]);
            } else {
                $query->where('orders.created_at', '<=', $to);
            }
        }

        return $query;
    }

    public function getSalesSummary(Builder $baseQuery): array
    {
        $agg = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as total_orders,
                COALESCE(SUM(subtotal), 0) as penjualan_produk,
                COALESCE(SUM(ongkos_kirim), 0) as total_ongkir,
                COALESCE(SUM(biaya_admin_midtrans), 0) as total_biaya_admin,
                COALESCE(SUM(total_bayar), 0) as total_pembayaran
            ')
            ->first();

        return [
            'total_orders' => (int) ($agg->total_orders ?? 0),
            'penjualan_produk' => (int) ($agg->penjualan_produk ?? 0),
            'total_ongkir' => (int) ($agg->total_ongkir ?? 0),
            'total_biaya_admin' => (int) ($agg->total_biaya_admin ?? 0),
            'total_pembayaran' => (int) ($agg->total_pembayaran ?? 0),
        ];
    }

    public function getProductionRows(Builder $baseQuery): Collection
    {
        $filteredOrderIds = (clone $baseQuery)->select('orders.id');

        return DB::table('order_items')
            ->whereIn('order_items.order_id', $filteredOrderIds)
            ->select(
                'order_items.snapshot_nama_produk',
                'order_items.snapshot_varian',
                'order_items.snapshot_spesifikasi',
                DB::raw('COUNT(DISTINCT order_items.order_id) as total_orders'),
                DB::raw('COALESCE(SUM(order_items.qty), 0) as total_qty'),
                DB::raw('COALESCE(SUM(order_items.snapshot_berat_gram * order_items.qty), 0) as total_berat_gram'),
                DB::raw('COALESCE(SUM(order_items.subtotal_item), 0) as total_subtotal')
            )
            ->groupBy(
                'order_items.snapshot_nama_produk',
                'order_items.snapshot_varian',
                'order_items.snapshot_spesifikasi'
            )
            ->orderBy('order_items.snapshot_nama_produk')
            ->orderBy('order_items.snapshot_varian')
            ->orderBy('order_items.snapshot_spesifikasi')
            ->get();
    }

    public function getFilterOptions(): array
    {
        return [
            'events' => Event::withTrashed()
                ->orderByDesc('tanggal_mulai')
                ->get(['id', 'nama_event', 'deleted_at']),
            'categories' => Category::query()
                ->orderBy('nama_kategori')
                ->get(['id', 'nama_kategori']),
            'paymentStatuses' => self::VALID_PAYMENT_STATUSES,
            'orderStatuses' => self::VALID_ORDER_STATUSES,
            'fulfillmentMethods' => self::VALID_FULFILLMENT_METHODS,
            'paymentStatusLabels' => self::paymentStatusLabels(),
            'orderStatusLabels' => self::orderStatusLabels(),
            'fulfillmentMethodLabels' => self::fulfillmentMethodLabels(),
        ];
    }

    public function resolveDateBy(Request $request): string
    {
        $dateBy = (string) $request->query('date_by', 'created_at');

        return in_array($dateBy, self::VALID_DATE_BY, true) ? $dateBy : 'created_at';
    }

    public function describeActiveFilters(Request $request): string
    {
        $parts = [];

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $parts[] = "Kata Kunci: {$search}";
        }

        if ($request->filled('event_id')) {
            $eventId = (string) $request->query('event_id');
            if ($eventId === 'non_event') {
                $parts[] = 'Event: PO General';
            } elseif (ctype_digit($eventId)) {
                $event = Event::withTrashed()->find((int) $eventId);
                $parts[] = 'Event: '.self::formatEventLabel($event);
            }
        } else {
            $parts[] = 'Event: Semua';
        }

        if ($request->filled('category_id')) {
            $categoryIds = collect((array) $request->query('category_id'))
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->all();
            if ($categoryIds !== []) {
                $names = Category::whereIn('id', $categoryIds)->pluck('nama_kategori')->implode(', ');
                if ($names !== '') {
                    $parts[] = "Kategori: {$names}";
                }
            }
        }

        $metode = (string) $request->query('metode_pemenuhan', '');
        if (isset(self::fulfillmentMethodLabels()[$metode])) {
            $parts[] = 'Metode: '.self::fulfillmentMethodLabels()[$metode];
        }

        $paymentStatus = (string) $request->query('payment_status', '');
        if (isset(self::paymentStatusLabels()[$paymentStatus])) {
            $parts[] = 'Status Bayar: '.self::paymentStatusLabels()[$paymentStatus];
        }

        $orderStatus = (string) $request->query('order_status', '');
        if (isset(self::orderStatusLabels()[$orderStatus])) {
            $parts[] = 'Status Pesanan: '.self::orderStatusLabels()[$orderStatus];
        } elseif ($request->boolean('exclude_cancelled')) {
            $parts[] = 'Tanpa Pesanan Dibatalkan';
        }

        $dateLabel = $this->resolveDateBy($request) === 'paid_at' ? 'Periode Bayar' : 'Periode Pesan';
        $dateFrom = $this->parseDateParam((string) $request->query('date_from', ''));
        $dateTo = $this->parseDateParam((string) $request->query('date_to', ''));

        if ($dateFrom && $dateTo) {
            $parts[] = "{$dateLabel}: {$dateFrom->format('d/m/Y')} - {$dateTo->format('d/m/Y')}";
        } elseif ($dateFrom) {
            $parts[] = "{$dateLabel}: Mulai {$dateFrom->format('d/m/Y')}";
        } elseif ($dateTo) {
            $parts[] = "{$dateLabel}: s.d. {$dateTo->format('d/m/Y')}";
        }

        return implode(' | ', $parts);
    }

    public function buildFilenameSuffix(Request $request): string
    {
        $dateFrom = $this->parseDateParam((string) $request->query('date_from', ''));
        $dateTo = $this->parseDateParam((string) $request->query('date_to', ''));

        if ($dateFrom && $dateTo) {
            return $dateFrom->format('Y-m-d').'-sd-'.$dateTo->format('Y-m-d');
        }

        if ($dateFrom) {
            return 'mulai-'.$dateFrom->format('Y-m-d');
        }

        if ($dateTo) {
            return 'sd-'.$dateTo->format('Y-m-d');
        }

        return now()->format('Y-m-d');
    }

    private function parseDateParam(string $value): ?Carbon
    {
        $value = trim($value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}

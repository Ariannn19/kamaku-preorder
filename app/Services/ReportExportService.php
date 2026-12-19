<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(private readonly ReportQueryService $queryService) {}

    public function download(string $tab, Request $request, User $user): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $suffix = $this->queryService->buildFilenameSuffix($request);
        $filterText = $this->queryService->describeActiveFilters($request);

        match ($tab) {
            'sales' => [
                $filename = "laporan-penjualan-kamaku-{$suffix}.xlsx",
                $this->buildSalesSheet($sheet, $request, $user, $filterText),
            ],
            'production' => [
                $filename = "rekap-produksi-kamaku-{$suffix}.xlsx",
                $this->buildProductionSheet($sheet, $request, $user, $filterText),
            ],
            default => [
                $filename = "laporan-pemenuhan-pesanan-kamaku-{$suffix}.xlsx",
                $this->buildFulfillmentSheet($sheet, $request, $user, $filterText),
            ],
        };

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(true);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function buildSalesSheet(Worksheet $sheet, Request $request, User $user, string $filterText): void
    {
        $sheet->setTitle('Penjualan & Omzet');
        $headers = [
            'No',
            'Kode Pesanan',
            'Tgl Pesan',
            'Tgl Bayar',
            'Customer',
            'Email',
            'Event / Sumber PO',
            'Metode Pemenuhan',
            'Metode Bayar',
            'Status Bayar',
            'Status Pesanan',
            'Omzet Produk (Rp)',
            'Ongkos Kirim (Rp)',
            'Biaya Admin (Rp)',
            'Total Bayar (Rp)',
        ];
        $widths = [6, 20, 18, 18, 22, 26, 26, 19, 16, 19, 19, 18, 17, 17, 18];

        $this->writeMetaAndHeader($sheet, 'Laporan Penjualan & Omzet KamaKu', $user, $filterText, $headers, $widths);

        $orders = $this->queryService->buildFilteredOrderQuery($request)
            ->with([
                'user:id,name,email',
                'event' => fn ($q) => $q->withTrashed()->select('id', 'nama_event', 'deleted_at'),
            ])
            ->latest('orders.created_at')
            ->get();

        $paymentLabels = ReportQueryService::paymentStatusLabels();
        $orderLabels = ReportQueryService::orderStatusLabels();
        $methodLabels = ReportQueryService::fulfillmentMethodLabels();

        if ($orders->isEmpty()) {
            $this->writeEmptyRow($sheet, count($headers));

            return;
        }

        $row = 6;
        foreach ($orders as $index => $order) {
            $this->setNumber($sheet, 1, $row, $index + 1);
            $this->setString($sheet, 2, $row, $order->kode_pesanan);
            $this->setString($sheet, 3, $row, $order->created_at?->format('d/m/Y H:i') ?? '-');
            $this->setString($sheet, 4, $row, $order->paid_at?->format('d/m/Y H:i') ?? '-');
            $this->setString($sheet, 5, $row, $order->user?->name ?? $order->snapshot_nama_penerima ?? '-');
            $this->setString($sheet, 6, $row, $order->user?->email ?? '-');
            $this->setString($sheet, 7, $row, ReportQueryService::formatEventLabel($order->event));
            $this->setString($sheet, 8, $row, $methodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan);
            $this->setString($sheet, 9, $row, ReportQueryService::formatPaymentMethod($order->metode_pembayaran));
            $this->setString($sheet, 10, $row, $paymentLabels[$order->payment_status] ?? $order->payment_status);
            $this->setString($sheet, 11, $row, $orderLabels[$order->order_status] ?? $order->order_status);
            $this->setNumber($sheet, 12, $row, (int) $order->subtotal);
            $this->setNumber($sheet, 13, $row, (int) $order->ongkos_kirim);
            $this->setNumber($sheet, 14, $row, (int) $order->biaya_admin_midtrans);
            $this->setNumber($sheet, 15, $row, (int) $order->total_bayar);
            $row++;
        }

        $lastDataRow = $row - 1;
        $this->styleDataRows($sheet, count($headers), $lastDataRow, [12, 13, 14, 15]);
        $sheet->setAutoFilter('A5:'.Coordinate::stringFromColumnIndex(count($headers)).$lastDataRow);

        $this->setString($sheet, 11, $row, 'TOTAL');
        foreach ([12, 13, 14, 15] as $col) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->setCellValueExplicit("{$colLetter}{$row}", "=SUM({$colLetter}6:{$colLetter}{$lastDataRow})", DataType::TYPE_FORMULA);
            $sheet->getStyle("{$colLetter}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $this->styleTotalRow($sheet, count($headers), $row, 11);
    }

    private function buildProductionSheet(Worksheet $sheet, Request $request, User $user, string $filterText): void
    {
        $sheet->setTitle('Rekap Produksi');
        $headers = [
            'No',
            'Nama Produk',
            'Varian',
            'Spesifikasi',
            'Jumlah Pesanan',
            'Total Qty (pcs)',
            'Total Berat (g)',
            'Total Nilai Produk (Rp)',
        ];
        $widths = [6, 32, 22, 22, 16, 16, 16, 22];

        $this->writeMetaAndHeader($sheet, 'Rekap Produksi KamaKu', $user, $filterText, $headers, $widths);

        $rows = $this->queryService->getProductionRows($this->queryService->buildFilteredOrderQuery($request));

        if ($rows->isEmpty()) {
            $this->writeEmptyRow($sheet, count($headers));

            return;
        }

        $row = 6;
        foreach ($rows as $index => $item) {
            $this->setNumber($sheet, 1, $row, $index + 1);
            $this->setString($sheet, 2, $row, $item->snapshot_nama_produk ?? '-');
            $this->setString($sheet, 3, $row, $item->snapshot_varian ?? '-');
            $this->setString($sheet, 4, $row, $item->snapshot_spesifikasi ?? '-');
            $this->setNumber($sheet, 5, $row, (int) $item->total_orders);
            $this->setNumber($sheet, 6, $row, (int) $item->total_qty);
            $this->setNumber($sheet, 7, $row, (int) $item->total_berat_gram);
            $this->setNumber($sheet, 8, $row, (int) $item->total_subtotal);
            $row++;
        }

        $lastDataRow = $row - 1;
        $this->styleDataRows($sheet, count($headers), $lastDataRow, [5, 6, 7, 8]);
        $sheet->setAutoFilter('A5:'.Coordinate::stringFromColumnIndex(count($headers)).$lastDataRow);

        $this->setString($sheet, 5, $row, 'TOTAL');
        foreach ([6, 7, 8] as $col) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->setCellValueExplicit("{$colLetter}{$row}", "=SUM({$colLetter}6:{$colLetter}{$lastDataRow})", DataType::TYPE_FORMULA);
            $sheet->getStyle("{$colLetter}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $this->styleTotalRow($sheet, count($headers), $row, 5);
    }

    private function buildFulfillmentSheet(Worksheet $sheet, Request $request, User $user, string $filterText): void
    {
        $sheet->setTitle('Pemenuhan Pesanan');
        $headers = [
            'No',
            'Kode Pesanan',
            'Tgl Pesan',
            'Event / Lokasi Booth',
            'Metode',
            'Penerima',
            'No. Telepon',
            'Alamat Lengkap',
            'Kode Pos',
            'Berat (g)',
            'Kurir & Layanan',
            'Estimasi Kurir',
            'No. Resi',
            'Status Pesanan',
            'Estimasi Selesai',
            'Catatan Admin',
        ];
        $widths = [6, 20, 18, 28, 19, 22, 16, 36, 11, 12, 20, 15, 22, 19, 16, 28];

        $this->writeMetaAndHeader($sheet, 'Laporan Pemenuhan Pesanan KamaKu', $user, $filterText, $headers, $widths);

        $orders = $this->queryService->buildFilteredOrderQuery($request)
            ->with([
                'user:id,name,email',
                'event' => fn ($q) => $q->withTrashed()->select('id', 'nama_event', 'lokasi_booth_ots', 'deleted_at'),
            ])
            ->latest('orders.created_at')
            ->get();

        $orderLabels = ReportQueryService::orderStatusLabels();
        $methodLabels = ReportQueryService::fulfillmentMethodLabels();

        if ($orders->isEmpty()) {
            $this->writeEmptyRow($sheet, count($headers));

            return;
        }

        $row = 6;
        foreach ($orders as $index => $order) {
            $kurir = trim(($order->kurir ? strtoupper($order->kurir) : '').' '.($order->layanan_kurir ?? ''));

            $this->setNumber($sheet, 1, $row, $index + 1);
            $this->setString($sheet, 2, $row, $order->kode_pesanan);
            $this->setString($sheet, 3, $row, $order->created_at?->format('d/m/Y H:i') ?? '-');
            $this->setString($sheet, 4, $row, ReportQueryService::formatEventLabel($order->event, true));
            $this->setString($sheet, 5, $row, $methodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan);
            $this->setString($sheet, 6, $row, $order->snapshot_nama_penerima ?? $order->user?->name ?? '-');
            $this->setString($sheet, 7, $row, $order->snapshot_no_telepon ?? '-');
            $this->setString($sheet, 8, $row, $order->snapshot_alamat_lengkap ?? '-');
            $this->setString($sheet, 9, $row, $order->snapshot_kode_pos ?? '-');
            $this->setNumber($sheet, 10, $row, (int) $order->total_berat_gram);
            $this->setString($sheet, 11, $row, $kurir !== '' ? $kurir : '-');
            $this->setString($sheet, 12, $row, $order->estimasi_pengiriman ?: '-');
            $this->setString($sheet, 13, $row, $order->nomor_resi ?: '-');
            $this->setString($sheet, 14, $row, $orderLabels[$order->order_status] ?? $order->order_status);
            $this->setString($sheet, 15, $row, $order->estimasi_selesai?->format('d/m/Y') ?? '-');
            $this->setString($sheet, 16, $row, $order->catatan_admin ?: '-');
            $row++;
        }

        $lastDataRow = $row - 1;
        $this->styleDataRows($sheet, count($headers), $lastDataRow, [10]);
        $sheet->getStyle("H6:H{$lastDataRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("P6:P{$lastDataRow}")->getAlignment()->setWrapText(true);
        $sheet->setAutoFilter('A5:'.Coordinate::stringFromColumnIndex(count($headers)).$lastDataRow);

        $this->setString($sheet, 1, $row, 'TOTAL');
        $sheet->setCellValueExplicit("B{$row}", "=COUNTA(B6:B{$lastDataRow})", DataType::TYPE_FORMULA);
        $this->setString($sheet, 3, $row, 'pesanan');
        $this->setString($sheet, 9, $row, 'TOTAL');
        $sheet->setCellValueExplicit("J{$row}", "=SUM(J6:J{$lastDataRow})", DataType::TYPE_FORMULA);
        $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $this->styleTotalRow($sheet, count($headers), $row, 9);
    }

    private function writeMetaAndHeader(
        Worksheet $sheet,
        string $title,
        User $user,
        string $filterText,
        array $headers,
        array $widths
    ): void {
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->mergeCells("A3:{$lastCol}3");

        $this->setString($sheet, 1, 1, $title);
        $this->setString($sheet, 2, 2, 'Diunduh pada: '.now()->format('d/m/Y H:i').' WIB | Oleh: '.$user->name.' ('.ucfirst($user->role).')');
        $this->setString($sheet, 3, 3, 'Filter aktif: '.$filterText);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1B365D');
        $sheet->getStyle('A2:A3')->getFont()->setSize(10)->getColor()->setARGB('FF475569');
        $sheet->getRowDimension(1)->setRowHeight(24);

        foreach ($headers as $index => $label) {
            $col = $index + 1;
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $this->setString($sheet, $col, 5, $label);
            $sheet->getColumnDimension($colLetter)->setWidth($widths[$index] ?? 16);
        }

        $headerStyle = $sheet->getStyle("A5:{$lastCol}5");
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1B365D');
        $headerStyle->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF1B365D');
        $sheet->getRowDimension(5)->setRowHeight(28);
        $sheet->freezePane('A6');
    }

    private function writeEmptyRow(Worksheet $sheet, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->mergeCells("A6:{$lastCol}6");
        $this->setString($sheet, 1, 6, 'Tidak ada data yang sesuai filter.');
        $sheet->getStyle("A6:{$lastCol}6")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A6:{$lastCol}6")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FFCBD5E1');
        $sheet->getRowDimension(6)->setRowHeight(24);
    }

    private function styleDataRows(Worksheet $sheet, int $colCount, int $lastRow, array $numericCols): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $dataRange = "A6:{$lastCol}{$lastRow}";

        $sheet->getStyle($dataRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($dataRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FFCBD5E1');
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ($numericCols as $col) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->getStyle("{$colLetter}6:{$colLetter}{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("{$colLetter}6:{$colLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
    }

    private function styleTotalRow(Worksheet $sheet, int $colCount, int $row, int $labelCol): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $range = "A{$row}:{$lastCol}{$row}";

        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEBF0F7');
        $sheet->getStyle($range)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setARGB('FF1B365D');
        $sheet->getStyle($range)->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF1B365D');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle(Coordinate::stringFromColumnIndex($labelCol).$row)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function setString(Worksheet $sheet, int $col, int $row, mixed $value): void
    {
        $coord = Coordinate::stringFromColumnIndex($col).$row;
        $sheet->setCellValueExplicit($coord, (string) ($value ?? ''), DataType::TYPE_STRING);
    }

    private function setNumber(Worksheet $sheet, int $col, int $row, int $value): void
    {
        $coord = Coordinate::stringFromColumnIndex($col).$row;
        $sheet->setCellValueExplicit($coord, $value, DataType::TYPE_NUMERIC);
    }
}

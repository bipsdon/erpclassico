<?php

namespace App\Exports;

use App\Helpers\NepaliDate;
use App\Models\Client;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithProperties;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClientLedgerExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    WithStyles,
    WithColumnWidths,
    WithProperties,
    WithEvents
{
    private Collection $events;
    private float $totalBilled;
    private float $totalPaid;
    private float $netBalance;
    private int   $totalPieces;
    private int   $dataRowCount;
    private float $openingBalance = 0.0;
    private bool  $filtered = false;

    public function __construct(
        private readonly Client $client,
        private readonly ?string $adStart = null,
        private readonly ?string $adEnd = null,
    ) {
        $orders   = $client->orders()->with(['bill', 'stageLogs'])->orderBy('order_date')->orderBy('id')->get();
        $payments = $client->payments()->orderBy('payment_date')->orderBy('id')->get();

        $this->filtered = $adStart !== null && $adEnd !== null;

        $raw = collect();
        foreach ($orders as $order) {
            $raw->push([
                'type'     => 'order',
                'sort_key' => $order->order_date->format('Y-m-d') . '-A-' . $order->id,
                'date'     => $order->order_date->format('Y-m-d'),
                'order'    => $order,
                'debit'    => optional($order->bill)->amount ?? 0,
                'credit'   => 0,
            ]);
        }
        foreach ($payments as $payment) {
            $raw->push([
                'type'     => 'payment',
                'sort_key' => $payment->payment_date->format('Y-m-d') . '-B-' . $payment->id,
                'date'     => $payment->payment_date->format('Y-m-d'),
                'payment'  => $payment,
                'debit'    => 0,
                'credit'   => $payment->amount,
            ]);
        }

        $sorted  = $raw->sortBy('sort_key')->values();

        // All-time totals
        $this->totalBilled = $orders->sum(fn ($o) => optional($o->bill)->amount ?? 0);
        $this->totalPaid   = $payments->sum('amount');
        $this->netBalance  = $this->totalBilled - $this->totalPaid;
        $this->totalPieces = $orders->sum('quantity');

        // Running balance across all events
        $running = 0;
        $all = $sorted->map(function ($event) use (&$running) {
            $running += $event['debit'] - $event['credit'];
            $event['running_balance'] = $running;
            return $event;
        });

        // Apply period filter with opening balance
        if ($this->filtered) {
            $before = $all->filter(fn ($e) => $e['date'] < $adStart);
            $this->openingBalance = $before->last()['running_balance'] ?? 0;

            // Period totals
            $inRange = $all->filter(fn ($e) => $e['date'] >= $adStart && $e['date'] <= $adEnd)->values();
            $this->totalBilled = $inRange->sum('debit');
            $this->totalPaid   = $inRange->sum('credit');
            $this->netBalance  = $this->totalBilled - $this->totalPaid;
            $this->totalPieces = $inRange->where('type', 'order')->sum(fn ($e) => $e['order']->quantity);

            $this->events = $inRange;
            $this->dataRowCount = $inRange->count() + ($this->openingBalance != 0 ? 1 : 0);
        } else {
            $this->events = $all;
            $this->dataRowCount = $all->count();
        }
    }

    public function collection(): Collection
    {
        $rows = collect();

        // Opening balance row (only when a period filter is active and there is a carry-in)
        if ($this->filtered && $this->openingBalance != 0) {
            $rows->push([
                'date'        => 'Opening',
                'bs_date'     => '',
                'type'        => 'Balance',
                'avatar'      => '',
                'description' => 'Opening balance carried in',
                'stage'       => '',
                'delivered'   => '',
                'pieces'      => '',
                'debit'       => '',
                'credit'      => '',
                'balance'     => $this->openingBalance,
            ]);
        }

        $rows = $rows->merge($this->events->map(function ($event) {
            if ($event['type'] === 'order') {
                $order  = $event['order'];
                $runBal = $event['running_balance'];
                $deliveredLog = $order->stageLogs->first(fn ($l) => $l->to_stage === 'delivered');
                $bsDate = NepaliDate::format($order->order_date);
                return [
                    'date'        => $order->order_date->format('d M Y'),
                    'bs_date'     => $bsDate,
                    'type'        => 'Order',
                    'avatar'      => $order->avatar_initials,
                    'description' => $order->order_number
                                     . ($order->whatsapp_order_id ? ' · ' . $order->whatsapp_order_id : ''),
                    'stage'       => $order->stage_label,
                    'delivered'   => $deliveredLog?->created_at?->format('d M Y') ?? '',
                    'pieces'      => $order->quantity ?: '',
                    'debit'       => $event['debit'] > 0 ? $event['debit'] : '',
                    'credit'      => '',
                    'balance'     => $runBal,
                ];
            } else {
                $pmt    = $event['payment'];
                $runBal = $event['running_balance'];
                $bsDate = NepaliDate::format($pmt->payment_date);
                $desc   = 'Payment received';
                if ($pmt->method_label !== '—') $desc .= ' (' . $pmt->method_label . ')';
                if ($pmt->reference)             $desc .= ' · Ref: ' . $pmt->reference;
                if ($pmt->notes)                 $desc .= ' — ' . $pmt->notes;
                return [
                    'date'        => $pmt->payment_date->format('d M Y'),
                    'bs_date'     => $bsDate,
                    'type'        => 'Payment',
                    'avatar'      => '',
                    'description' => $desc,
                    'stage'       => '',
                    'delivered'   => '',
                    'pieces'      => '',
                    'debit'       => '',
                    'credit'      => $pmt->amount,
                    'balance'     => $runBal,
                ];
            }
        }));

        // Totals row
        $closing = $this->events->isNotEmpty()
            ? $this->events->last()['running_balance']
            : $this->openingBalance;
        $rows->push([
            'date'        => '',
            'bs_date'     => '',
            'type'        => '',
            'avatar'      => '',
            'description' => 'TOTAL',
            'stage'       => '',
            'delivered'   => '',
            'pieces'      => $this->totalPieces,
            'debit'       => $this->totalBilled,
            'credit'      => $this->totalPaid,
            'balance'     => $closing,
        ]);

        return $rows;
    }

    public function headings(): array
    {
        return ['Date (AD)', 'Date (BS)', 'Type', 'Avatar', 'Description', 'Stage', 'Delivered', 'Pieces', 'Debit (Rs.)', 'Credit (Rs.)', 'Balance (Rs.)'];
    }

    public function title(): string
    {
        return 'Statement';
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->dataRowCount + 2 + 2;

        return [
            3        => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEEF2FF']],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM]],
            ],
            'H' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]],
            'I' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]],
            'J' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]],
            'K' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 14, 'B' => 16, 'C' => 10, 'D' => 7, 'E' => 36, 'F' => 14, 'G' => 14, 'H' => 8, 'I' => 14, 'J' => 14, 'K' => 16];
    }

    public function properties(): array
    {
        return [
            'title'   => $this->client->name . ' — Account Statement'
                       . ($this->filtered ? ' (' . $this->adStart . ' to ' . $this->adEnd . ')' : ''),
            'subject' => 'Client Ledger — ' . now()->format('d M Y'),
            'creator' => config('app.name'),
        ];
    }

    public function registerEvents(): array
    {
        $client     = $this->client;
        $netBalance = $this->netBalance;

        return [
            AfterSheet::class => function (AfterSheet $event) use ($client, $netBalance) {
                $sheet = $event->sheet->getDelegate();
                $sheet->insertNewRowBefore(1, 2);

                $sheet->setCellValue('A1', $client->name . ' — Account Statement');
                $balLabel = $netBalance < 0
                    ? 'In Credit: Rs. ' . number_format(abs($netBalance), 2)
                    : ($netBalance == 0 ? 'Fully Settled' : 'Outstanding: Rs. ' . number_format($netBalance, 2));
                $sheet->setCellValue('A2',
                    'Generated: ' . now()->format('d M Y H:i')
                    . ($client->phone ? '   |   Phone: ' . $client->phone : '')
                    . '   |   ' . $balLabel
                );

                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A2:K2');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['argb' => 'FF1E3A5F']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['size' => 9.5, 'color' => ['argb' => 'FF666666']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->getRowDimension(2)->setRowHeight(15);
                $sheet->freezePane('A4');
            },
        ];
    }
}

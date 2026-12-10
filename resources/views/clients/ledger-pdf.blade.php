<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $client->name }} — Ledger</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a1a1a; background: #fff; }

        .page-header { background: #1e3a5f; color: #fff; padding: 16px 24px 12px; margin-bottom: 14px; }
        .page-header h1 { font-size: 16px; font-weight: 700; letter-spacing: .4px; }
        .page-header .sub { font-size: 9.5px; opacity: .75; margin-top: 2px; }

        .summary { margin: 0 24px 14px; display: table; width: calc(100% - 48px); border-collapse: collapse; }
        .summary-box   { display: table-cell; text-align: center; padding: 5px 4px; }
        .summary-inner { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 3px; padding: 7px 4px; }
        .summary-num   { font-size: 12px; font-weight: 700; }
        .summary-lbl   { font-size: 8px; color: #666; margin-top: 1px; }
        .c-blue   { color: #1e3a5f; }
        .c-green  { color: #198754; }
        .c-red    { color: #dc3545; }
        .c-grey   { color: #6c757d; }

        .section-title {
            font-size: 8.5px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .7px; color: #1e3a5f;
            border-bottom: 2px solid #1e3a5f;
            padding-bottom: 3px; margin: 0 24px 7px;
        }

        table.ledger { width: calc(100% - 48px); margin: 0 24px; border-collapse: collapse; }
        table.ledger th {
            background: #1e3a5f; color: #fff;
            padding: 5px 7px; font-size: 8px;
            text-transform: uppercase; letter-spacing: .3px;
            text-align: left;
        }
        table.ledger th.r, table.ledger td.r { text-align: right; }
        table.ledger th.c, table.ledger td.c { text-align: center; }
        table.ledger td { padding: 5px 7px; border-bottom: 1px solid #e9ecef; font-size: 9px; vertical-align: top; }
        table.ledger tr.row-order:nth-child(even) td  { background: #fafafa; }
        table.ledger tr.row-payment td { background: #f0fdf4; font-style: italic; color: #166534; }
        table.ledger tr.row-payment td.r { font-style: normal; font-weight: 600; }
        table.ledger tr.totals td {
            background: #eef2ff; font-weight: 700;
            border-top: 2px solid #1e3a5f; font-size: 9.5px;
            font-style: normal;
        }
        .bs-date { font-size: 7.5px; color: #888; display: block; margin-top: 1px; }
        .avatar-circle {
            width: 28px; height: 28px; border-radius: 50%;
            display: inline-block; overflow: hidden;
            vertical-align: middle; flex-shrink: 0;
        }
        .avatar-img { width: 28px; height: 28px; object-fit: cover; border-radius: 50%; display: block; }
        .avatar-fallback {
            width: 28px; height: 28px; border-radius: 50%;
            background: linear-gradient(135deg,#6c757d,#495057);
            color: #fff; display: table-cell; vertical-align: middle;
            text-align: center; font-size: 7px; font-weight: 700; letter-spacing: -.3px;
        }
        .stage-badge {
            display: inline-block; padding: 1px 5px; border-radius: 2px;
            font-size: 7.5px; font-weight: 700; text-transform: uppercase;
        }
        .s-delivered { background: #198754; color: #fff; }
        .s-ready     { background: #0dcaf0; color: #000; }
        .s-design    { background: #0d6efd; color: #fff; }
        .s-print     { background: #ffc107; color: #000; }
        .s-sew       { background: #6c757d; color: #fff; }
        .bal-due    { color: #dc3545; font-weight: 700; }
        .bal-credit { color: #198754; font-weight: 700; }
        .bal-zero   { color: #6c757d; }
        .footer {
            margin: 14px 24px 0; border-top: 1px solid #dee2e6;
            padding-top: 7px; font-size: 8px; color: #aaa; text-align: right;
        }
    </style>
</head>
<body>

<div class="page-header">
    <h1>{{ $client->name }} — Account Statement</h1>
    <div class="sub">
        @if($period)
            Period: {{ $period['label'] }}
            ({{ \Carbon\Carbon::parse($period['start'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($period['end'])->format('d M Y') }})
        @else
            All-time
        @endif
        &nbsp;·&nbsp; Generated {{ now()->format('d M Y, H:i') }}
        @if($client->phone) &nbsp;·&nbsp; {{ $client->phone }} @endif
    </div>
</div>

{{-- ── Summary ──────────────────────────────────────────── --}}
@php
    if ($period) {
        $sumBilled  = $events->sum('debit');
        $sumPaid    = $events->sum('credit');
        $closingBal = $events->isNotEmpty() ? $events->last()['running_balance'] : $openingBalance;
    } else {
        $sumBilled  = $totalBilled;
        $sumPaid    = $totalPaid;
        $closingBal = $netBalance;
    }
@endphp
<div class="summary">
    @if($period && $openingBalance != 0)
        <div class="summary-box">
            <div class="summary-inner">
                <div class="summary-num {{ $openingBalance < 0 ? 'c-green' : 'c-red' }}">
                    @if($openingBalance < 0)(Rs. {{ number_format(abs($openingBalance), 2) }})
                    @else Rs. {{ number_format($openingBalance, 2) }} @endif
                </div>
                <div class="summary-lbl">Opening Balance</div>
            </div>
        </div>
    @endif
    <div class="summary-box">
        <div class="summary-inner">
            <div class="summary-num c-blue">Rs. {{ number_format($sumBilled, 2) }}</div>
            <div class="summary-lbl">{{ $period ? 'Period Billed' : 'Total Billed' }}</div>
        </div>
    </div>
    <div class="summary-box">
        <div class="summary-inner">
            <div class="summary-num c-green">Rs. {{ number_format($sumPaid, 2) }}</div>
            <div class="summary-lbl">{{ $period ? 'Period Collected' : 'Total Paid' }}</div>
        </div>
    </div>
    <div class="summary-box">
        <div class="summary-inner">
            @if($closingBal < 0)
                <div class="summary-num c-green">(Rs. {{ number_format(abs($closingBal), 2) }})</div>
                <div class="summary-lbl">In Credit</div>
            @elseif($closingBal == 0)
                <div class="summary-num c-grey">Rs. 0.00</div>
                <div class="summary-lbl">Settled</div>
            @else
                <div class="summary-num c-red">Rs. {{ number_format($closingBal, 2) }}</div>
                <div class="summary-lbl">Outstanding</div>
            @endif
        </div>
    </div>
</div>

@php use App\Helpers\NepaliDate; @endphp
{{-- ── Statement table ─────────────────────────────────── --}}
<div class="section-title">Account Statement</div>

<table class="ledger">
    <thead>
        <tr>
            <th style="width:13%">Date (AD / BS)</th>
            <th style="width:5%"></th>
            <th>Description</th>
            <th class="c" style="width:6%">Pcs</th>
            <th class="r" style="width:12%">Debit (Rs.)</th>
            <th class="r" style="width:12%">Credit (Rs.)</th>
            <th class="r" style="width:13%">Balance (Rs.)</th>
        </tr>
    </thead>
    <tbody>
        @if($period && $openingBalance != 0)
            <tr class="row-order" style="background:#f5f5ff">
                <td>Opening</td>
                <td></td>
                <td><em>Opening balance carried in from previous period</em></td>
                <td class="c">—</td>
                <td class="r">—</td>
                <td class="r">—</td>
                <td class="r {{ $openingBalance < 0 ? 'bal-credit' : 'bal-due' }}">
                    @if($openingBalance < 0)({{ number_format(abs($openingBalance), 2) }})
                    @else {{ number_format($openingBalance, 2) }} @endif
                </td>
            </tr>
        @endif
        @foreach($events as $event)
            @if($event['type'] === 'order')
                @php
                    $order  = $event['order'];
                    $debit  = $event['debit'];
                    $runBal = $event['running_balance'];
                    $stageClass = 's-' . $order->stage;
                @endphp
                <tr class="row-order">
                    <td>
                        {{ $order->order_date->format('d M Y') }}
                        <span class="bs-date">{{ NepaliDate::format($order->order_date) }}</span>
                    </td>
                    <td style="text-align:center;vertical-align:middle;padding:4px 3px">
                        @php
                            // Resolve an embeddable image src for DomPDF.
                            // Uploaded photos: use absolute filesystem path.
                            // External URLs (Facebook CDN): use the URL directly.
                            $avatarSrc = null;
                            if ($order->profile_photo_path) {
                                $absPath = storage_path('app/public/' . $order->profile_photo_path);
                                if (file_exists($absPath)) {
                                    $avatarSrc = $absPath;
                                }
                            } elseif ($order->profile_picture_url) {
                                $avatarSrc = $order->profile_picture_url;
                            }
                        @endphp
                        @if($avatarSrc)
                            <img src="{{ $avatarSrc }}" class="avatar-img" alt="">
                        @else
                            <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#6c757d,#495057);display:table;margin:0 auto">
                                <div style="display:table-cell;vertical-align:middle;text-align:center;color:#fff;font-size:7px;font-weight:700">
                                    {{ $order->avatar_initials }}
                                </div>
                            </div>
                        @endif
                    </td>
                    <td>
                        {{ $order->order_number }}
                        @if($order->whatsapp_order_id) &nbsp;· {{ $order->whatsapp_order_id }} @endif
                        &nbsp;<span class="stage-badge {{ $stageClass }}">{{ $order->stage_label }}</span>
                    </td>
                    <td class="c">{{ $order->quantity ?: '—' }}</td>
                    <td class="r">{{ $debit > 0 ? number_format($debit, 2) : '—' }}</td>
                    <td class="r">—</td>
                    <td class="r {{ $runBal < 0 ? 'bal-credit' : ($runBal > 0 ? 'bal-due' : 'bal-zero') }}">
                        @if($runBal < 0)({{ number_format(abs($runBal), 2) }})
                        @else {{ number_format($runBal, 2) }} @endif
                    </td>
                </tr>
            @else
                @php
                    $pmt    = $event['payment'];
                    $runBal = $event['running_balance'];
                @endphp
                <tr class="row-payment">
                    <td>
                        {{ $pmt->payment_date->format('d M Y') }}
                        <span class="bs-date">{{ NepaliDate::format($pmt->payment_date) }}</span>
                    </td>
                    <td></td>
                    <td>
                        Payment received
                        @if($pmt->method_label !== '—') ({{ $pmt->method_label }})@endif
                        @if($pmt->reference) · Ref: {{ $pmt->reference }}@endif
                        @if($pmt->notes)<br><span style="font-size:8px">{{ $pmt->notes }}</span>@endif
                    </td>
                    <td class="c">—</td>
                    <td class="r">—</td>
                    <td class="r">{{ number_format($pmt->amount, 2) }}</td>
                    <td class="r {{ $runBal < 0 ? 'bal-credit' : ($runBal > 0 ? 'bal-due' : 'bal-zero') }}">
                        @if($runBal < 0)({{ number_format(abs($runBal), 2) }})
                        @else {{ number_format($runBal, 2) }} @endif
                    </td>
                </tr>
            @endif
        @endforeach
    </tbody>
    <tfoot>
        <tr class="totals">
            <td colspan="3" style="text-align:right">Totals</td>
            <td class="c">{{ $events->where('type','order')->sum(fn($e) => $e['order']->quantity) }}</td>
            <td class="r">{{ number_format($sumBilled, 2) }}</td>
            <td class="r c-green">{{ number_format($sumPaid, 2) }}</td>
            <td class="r {{ $closingBal < 0 ? 'bal-credit' : ($closingBal > 0 ? 'bal-due' : 'bal-zero') }}">
                @if($closingBal < 0)({{ number_format(abs($closingBal), 2) }}) CR
                @else {{ number_format($closingBal, 2) }} @endif
            </td>
        </tr>
    </tfoot>
</table>

<div class="footer">
    {{ config('app.name') }} &nbsp;·&nbsp; Printed {{ now()->format('d M Y H:i') }}
    &nbsp;·&nbsp; Negative balance (amount) = client is in credit
</div>

</body>
</html>

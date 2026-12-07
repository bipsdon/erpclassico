@extends('layouts.app')
@section('title', 'Billing Dashboard')
@section('page-title')
    <i class="bi bi-graph-up-arrow me-2 text-success"></i>Billing Dashboard
@endsection

@php use App\Helpers\NepaliDate; @endphp

@push('styles')
<style>
    .stat-card  { transition: box-shadow .15s, transform .15s; }
    .stat-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.1) !important; transform: translateY(-2px); }
    .stat-icon  { width:48px; height:48px; border-radius:.5rem; display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0; }
    .stat-number{ font-size:1.6rem; font-weight:700; line-height:1.1; }
    .section-title { font-size:.875rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#6c757d; border-bottom:2px solid #dee2e6; padding-bottom:.4rem; margin-bottom:1rem; }
    .bar-track  { height:8px; background:#e9ecef; border-radius:4px; overflow:hidden; }
    .bar-fill   { height:100%; border-radius:4px; transition:width .4s; }
    .rank-num   { width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.75rem; font-weight:700; flex-shrink:0; }
    .trend-bar-wrap { display:flex; align-items:flex-end; gap:4px; height:60px; }
    .trend-bar  { flex:1; border-radius:3px 3px 0 0; min-height:3px; transition:height .3s; }
    .credit-badge { background:#d1fae5; color:#065f46; font-weight:600; padding:1px 8px; border-radius:20px; font-size:.78rem; }
</style>
@endpush

@section('content')

{{-- ── Period filter ────────────────────────────────────── --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <div class="text-muted small">
            Showing: <strong class="text-dark">{{ $monthOptions[$filterKey] ?? $filterKey }}</strong>
            &nbsp;·&nbsp;
            <span class="text-muted" style="font-size:.8rem">
                {{ \Carbon\Carbon::parse($adStart)->format('d M Y') }}
                – {{ \Carbon\Carbon::parse($adEnd)->format('d M Y') }}
            </span>
        </div>
    </div>
    <form method="GET" action="{{ route('billing.dashboard') }}" class="d-flex align-items-center gap-2">
        <label class="text-muted small mb-0">BS Month:</label>
        <select name="month" class="form-select form-select-sm" style="width:auto"
                onchange="this.form.submit()">
            @foreach($monthOptions as $key => $label)
                <option value="{{ $key }}" {{ $filterKey === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>

{{-- ── All-time headline stats ──────────────────────────── --}}
<div class="section-title"><i class="bi bi-infinity me-2"></i>All-Time Summary</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="stat-number text-primary">{{ number_format($clientCount) }}</div>
                    <div class="text-muted" style="font-size:.74rem">Total Clients</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="stat-number text-info" style="font-size:1.1rem">Rs.{{ number_format($allTimeBilled / 1000, 1) }}k</div>
                    <div class="text-muted" style="font-size:.74rem">Total Billed</div>
                    <div class="text-muted" style="font-size:.68rem">{{ number_format($allTimeBilled, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="stat-number text-success" style="font-size:1.1rem">Rs.{{ number_format($allTimeCollected / 1000, 1) }}k</div>
                    <div class="text-muted" style="font-size:.74rem">Total Collected</div>
                    <div class="text-muted" style="font-size:.68rem">{{ number_format($allTimeCollected, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon {{ $allTimeBalance > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' }}">
                    <i class="bi bi-{{ $allTimeBalance > 0 ? 'exclamation-circle' : 'check-circle' }}"></i>
                </div>
                <div>
                    <div class="stat-number {{ $allTimeBalance > 0 ? 'text-danger' : 'text-success' }}" style="font-size:1.1rem">
                        @if($allTimeBalance < 0)CR @endif Rs.{{ number_format(abs($allTimeBalance) / 1000, 1) }}k
                    </div>
                    <div class="text-muted" style="font-size:.74rem">
                        {{ $allTimeBalance > 0 ? 'Outstanding' : ($allTimeBalance < 0 ? 'Net Credit' : 'Fully Settled') }}
                    </div>
                    <div class="text-muted" style="font-size:.68rem">{{ number_format(abs($allTimeBalance), 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-person-exclamation"></i></div>
                <div>
                    <div class="stat-number text-warning">{{ number_format($clientsWithBalance) }}</div>
                    <div class="text-muted" style="font-size:.74rem">Clients with Dues</div>
                </div>
            </div>
        </div>
    </div>
    @if($allTimeBilled > 0)
    <div class="col-6 col-sm-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-percent"></i></div>
                <div>
                    @php $collectionRate = round($allTimeCollected / $allTimeBilled * 100, 1); @endphp
                    <div class="stat-number text-secondary">{{ $collectionRate }}%</div>
                    <div class="text-muted" style="font-size:.74rem">Collection Rate</div>
                    <div class="bar-track mt-1">
                        <div class="bar-fill bg-{{ $collectionRate >= 80 ? 'success' : ($collectionRate >= 50 ? 'warning' : 'danger') }}"
                             style="width:{{ min($collectionRate, 100) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- ── Period stats ──────────────────────────────────────── --}}
<div class="section-title">
    <i class="bi bi-calendar3 me-2"></i>{{ $monthOptions[$filterKey] ?? $filterKey }}
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-sm-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary" style="width:38px;height:38px;font-size:1.1rem"><i class="bi bi-cart-check"></i></div>
                    <div class="text-muted" style="font-size:.74rem">Orders</div>
                </div>
                <div class="stat-number text-primary">{{ number_format($periodOrders) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="stat-icon bg-secondary bg-opacity-10 text-secondary" style="width:38px;height:38px;font-size:1.1rem"><i class="bi bi-stack"></i></div>
                    <div class="text-muted" style="font-size:.74rem">Pieces</div>
                </div>
                <div class="stat-number text-secondary">{{ number_format($periodPieces) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="stat-icon bg-info bg-opacity-10 text-info" style="width:38px;height:38px;font-size:1.1rem"><i class="bi bi-receipt"></i></div>
                    <div class="text-muted" style="font-size:.74rem">Billed</div>
                </div>
                <div class="stat-number text-info" style="font-size:1.3rem">Rs. {{ number_format($periodBilled, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="stat-icon bg-success bg-opacity-10 text-success" style="width:38px;height:38px;font-size:1.1rem"><i class="bi bi-cash"></i></div>
                    <div class="text-muted" style="font-size:.74rem">Collected</div>
                </div>
                <div class="stat-number text-success" style="font-size:1.3rem">Rs. {{ number_format($periodCollected, 2) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- ── 3-column middle row ───────────────────────────────── --}}
<div class="row g-4 mb-4">

    {{-- ── Top debtors ─────────────────────────────────────── --}}
    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <span class="fw-semibold"><i class="bi bi-exclamation-circle text-danger me-2"></i>Outstanding Balances</span>
                <small class="text-muted ms-2 fw-normal">clients with dues, highest first</small>
            </div>
            @if($topDebtors->isEmpty())
                <div class="card-body text-center text-muted py-5">
                    <i class="bi bi-check-circle fs-3 text-success d-block mb-2"></i>
                    All accounts are settled.
                </div>
            @else
                <div class="list-group list-group-flush">
                    @php $maxBalance = $topDebtors->first()['balance']; @endphp
                    @foreach($topDebtors as $i => $row)
                        <a href="{{ route('clients.show', $row['client']) }}"
                           class="list-group-item list-group-item-action px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rank-num bg-danger bg-opacity-10 text-danger">{{ $i + 1 }}</div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <span class="fw-semibold text-dark" style="font-size:.88rem">{{ $row['client']->name }}</span>
                                        <span class="text-danger fw-bold" style="font-size:.9rem">Rs. {{ number_format($row['balance'], 2) }}</span>
                                    </div>
                                    <div class="d-flex gap-3 mt-1" style="font-size:.74rem; color:#888">
                                        <span>Billed Rs. {{ number_format($row['billed'], 2) }}</span>
                                        <span>Paid Rs. {{ number_format($row['paid'], 2) }}</span>
                                        <span>{{ $row['order_count'] }} orders</span>
                                    </div>
                                    <div class="bar-track mt-1">
                                        @php $paidPct = $row['billed'] > 0 ? min(($row['paid'] / $row['billed']) * 100, 100) : 0; @endphp
                                        <div class="bar-fill bg-success" style="width:{{ $paidPct }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
            @if($clientsInCredit->isNotEmpty())
                <div class="card-footer bg-white py-2 border-top">
                    <div class="text-muted small mb-1 fw-semibold">In Credit</div>
                    @foreach($clientsInCredit as $row)
                        <a href="{{ route('clients.show', $row['client']) }}"
                           class="d-flex justify-content-between align-items-center py-1 text-decoration-none">
                            <span class="text-dark" style="font-size:.82rem">{{ $row['client']->name }}</span>
                            <span class="credit-badge">CR Rs. {{ number_format(abs($row['balance']), 2) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ── Top clients by revenue ─────────────────────────── --}}
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <span class="fw-semibold"><i class="bi bi-trophy text-warning me-2"></i>Top Clients by Revenue</span>
            </div>
            @if($topByRevenue->isEmpty())
                <div class="card-body text-center text-muted py-5">No billing data yet.</div>
            @else
                <div class="list-group list-group-flush">
                    @php $maxBilled = $topByRevenue->first()['billed']; @endphp
                    @foreach($topByRevenue as $i => $row)
                        <a href="{{ route('clients.show', $row['client']) }}"
                           class="list-group-item list-group-item-action px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rank-num {{ $i === 0 ? 'bg-warning text-dark' : ($i === 1 ? 'bg-secondary bg-opacity-25 text-secondary' : 'bg-light text-muted border') }}">
                                    {{ $i + 1 }}
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <span class="fw-semibold text-dark" style="font-size:.88rem">{{ $row['client']->name }}</span>
                                        <span class="text-dark fw-bold" style="font-size:.88rem">Rs. {{ number_format($row['billed'], 2) }}</span>
                                    </div>
                                    <div class="d-flex gap-3 mt-1" style="font-size:.74rem; color:#888">
                                        <span>{{ $row['order_count'] }} orders</span>
                                        <span>{{ number_format($row['pieces']) }} pcs</span>
                                    </div>
                                    <div class="bar-track mt-1">
                                        <div class="bar-fill bg-primary"
                                             style="width:{{ $maxBilled > 0 ? round($row['billed'] / $maxBilled * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ── Payments by method + 6-month trend ─────────────── --}}
    <div class="col-12 col-xl-3">

        {{-- Period collections by method --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <span class="fw-semibold"><i class="bi bi-pie-chart text-success me-2"></i>Collections by Method</span>
                <small class="text-muted ms-1 fw-normal" style="font-size:.75rem">{{ $monthOptions[$filterKey] }}</small>
            </div>
            @if($paymentsByMethod->isEmpty())
                <div class="card-body text-muted text-center py-3" style="font-size:.85rem">No payments this month.</div>
            @else
                <div class="list-group list-group-flush">
                    @php $maxMethod = $paymentsByMethod->max('total'); @endphp
                    @foreach($paymentsByMethod as $row)
                        <div class="list-group-item px-3 py-2">
                            <div class="d-flex justify-content-between align-items-baseline mb-1">
                                <span class="fw-semibold" style="font-size:.82rem">
                                    {{ match($row->method) {
                                        'cash'          => 'Cash',
                                        'bank_transfer' => 'Bank Transfer',
                                        'esewa'         => 'eSewa',
                                        'khalti'        => 'Khalti',
                                        'cheque'        => 'Cheque',
                                        default         => $row->method ?? 'Other',
                                    } }}
                                </span>
                                <span class="text-muted" style="font-size:.78rem">Rs. {{ number_format($row->total, 2) }}</span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill bg-success"
                                     style="width:{{ $maxMethod > 0 ? round($row->total / $maxMethod * 100) : 0 }}%"></div>
                            </div>
                            <div class="text-muted mt-1" style="font-size:.7rem">{{ $row->cnt }} payment{{ $row->cnt > 1 ? 's' : '' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- 6-month trend bars --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <span class="fw-semibold"><i class="bi bi-bar-chart-line text-primary me-2"></i>6-Month Trend</span>
            </div>
            <div class="card-body px-3 py-3">
                @php $trendMax = max(collect($trend)->max('billed'), collect($trend)->max('collected'), 1); @endphp
                <div class="d-flex align-items-end gap-1 mb-2" style="height:72px">
                    @foreach($trend as $t)
                        <div class="d-flex flex-column align-items-center gap-1 flex-fill">
                            <div style="width:100%;display:flex;align-items:flex-end;gap:1px;height:60px">
                                <div class="bar-fill bg-primary flex-fill"
                                     style="height:{{ $trendMax > 0 ? round($t['billed'] / $trendMax * 60) : 0 }}px;border-radius:3px 3px 0 0"></div>
                                <div class="bar-fill bg-success flex-fill"
                                     style="height:{{ $trendMax > 0 ? round($t['collected'] / $trendMax * 60) : 0 }}px;border-radius:3px 3px 0 0"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex gap-1">
                    @foreach($trend as $t)
                        <div class="flex-fill text-center text-muted" style="font-size:.6rem;overflow:hidden">
                            {{ explode(' ', $t['label'])[0] }}
                        </div>
                    @endforeach
                </div>
                <div class="d-flex gap-3 mt-2" style="font-size:.72rem">
                    <span><span class="badge bg-primary" style="width:12px;height:12px;padding:0;border-radius:2px">&nbsp;</span> Billed</span>
                    <span><span class="badge bg-success" style="width:12px;height:12px;padding:0;border-radius:2px">&nbsp;</span> Collected</span>
                </div>
            </div>
        </div>

    </div>

</div>

{{-- ── Recent payments ──────────────────────────────────── --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-clock-history text-success me-2"></i>Recent Payments</span>
        <small class="text-muted">Last 15 across all clients</small>
    </div>
    @if($recentPayments->isEmpty())
        <div class="card-body text-center text-muted py-5">No payments recorded yet.</div>
    @else
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date (AD / BS)</th>
                    <th>Client</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th class="text-end">Amount</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentPayments as $pmt)
                <tr>
                    <td class="text-nowrap">
                        {{ $pmt->payment_date->format('d M Y') }}
                        <span class="d-block text-muted" style="font-size:.72rem">
                            {{ NepaliDate::format($pmt->payment_date) }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('clients.show', $pmt->client) }}"
                           class="text-decoration-none fw-semibold text-dark">
                            {{ $pmt->client->name }}
                        </a>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border" style="font-size:.72rem">
                            {{ $pmt->method_label }}
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:.82rem">{{ $pmt->reference ?: '—' }}</td>
                    <td class="text-end fw-semibold text-success">Rs. {{ number_format($pmt->amount, 2) }}</td>
                    <td class="text-muted" style="font-size:.78rem">{{ $pmt->recorder?->name ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@endsection

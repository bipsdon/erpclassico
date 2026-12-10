<?php

namespace App\Http\Controllers;

use App\Exports\ClientLedgerExport;
use App\Helpers\NepaliDate;
use App\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientController extends Controller
{
    public function index(): View
    {
        $clients = Client::withCount('orders')
            ->orderBy('name')
            ->paginate(30);

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes'   => 'nullable|string|max:2000',
        ]);

        $client = Client::create($data);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Client "' . $client->name . '" created.');
    }

    public function show(Client $client, Request $request): View
    {
        $orders = $client->orders()
            ->with(['bill', 'stageLogs'])
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        $payments = $client->payments()
            ->with('recorder')
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $totalBilled  = $orders->sum(fn ($o) => optional($o->bill)->amount ?? 0);
        $totalPaid    = $payments->sum('amount');
        $netBalance   = $totalBilled - $totalPaid;
        $totalPieces  = $orders->sum('quantity');

        // ── Build the full chronological event stream ──────────
        $events = collect();

        foreach ($orders as $order) {
            $events->push([
                'type'     => 'order',
                'sort_key' => $order->order_date->format('Y-m-d') . '-A-' . $order->id,
                'date'     => $order->order_date->format('Y-m-d'),
                'order'    => $order,
                'debit'    => optional($order->bill)->amount ?? 0,
                'credit'   => 0,
            ]);
        }

        foreach ($payments as $payment) {
            $events->push([
                'type'     => 'payment',
                'sort_key' => $payment->payment_date->format('Y-m-d') . '-B-' . $payment->id,
                'date'     => $payment->payment_date->format('Y-m-d'),
                'payment'  => $payment,
                'debit'    => 0,
                'credit'   => $payment->amount,
            ]);
        }

        $events = $events->sortBy('sort_key')->values();

        // Running balance across ALL events so any filtered view stays correct
        $running = 0;
        $events = $events->map(function ($event) use (&$running) {
            $running += $event['debit'] - $event['credit'];
            $event['running_balance'] = $running;
            return $event;
        });

        // ── Period filter ─────────────────────────────────────
        $period = $this->resolvePeriod($request);   // null = all time

        $openingBalance = 0;
        $filteredEvents = $events;

        if ($period !== null) {
            $before = $events->filter(fn ($e) => $e['date'] < $period['start']);
            $openingBalance = $before->last()['running_balance'] ?? 0;
            $filteredEvents = $events->filter(
                fn ($e) => $e['date'] >= $period['start'] && $e['date'] <= $period['end']
            )->values();
        }

        $periodBilled = $filteredEvents->sum('debit');
        $periodPaid   = $filteredEvents->sum('credit');
        $periodPieces = $filteredEvents->where('type', 'order')
            ->sum(fn ($e) => $e['order']->quantity);

        // ── Filter dropdown options ───────────────────────────
        // BS months that have events
        $bsMonthKeys = $events->map(fn ($e) =>
            NepaliDate::monthKey($e['type'] === 'order' ? $e['order']->order_date : $e['payment']->payment_date)
        )->unique()->sort()->values();

        $bsMonthOptions = $bsMonthKeys->mapWithKeys(fn ($k) => [$k => NepaliDate::monthLabel($k)]);

        // Fiscal quarters covering the data + current quarter
        $quarterKeys = collect();
        foreach ($events as $e) {
            $d = $e['type'] === 'order' ? $e['order']->order_date : $e['payment']->payment_date;
            $bs   = NepaliDate::toArray($d);
            $fy   = NepaliDate::fiscalYearFor($bs['year'], $bs['month']);
            $q    = NepaliDate::quarterFor($bs['month']);
            $quarterKeys->push($fy . '-Q' . $q);
        }
        // Always include the current quarter
        $t = NepaliDate::toArray(now());
        $quarterKeys->push(NepaliDate::fiscalYearFor($t['year'], $t['month']) . '-Q' . NepaliDate::quarterFor($t['month']));

        $quarterOptions = $quarterKeys->unique()->sort()->values()
            ->mapWithKeys(function ($key) {
                [$fy, $q] = explode('-Q', $key);
                return [$key => NepaliDate::quarterLabel((int) $fy, (int) $q)];
            });

        // Active filter values for pre-selecting controls
        $filterMonth   = $period !== null && $period['mode'] === 'month'   ? $period['month']   : null;
        $filterQuarter = $period !== null && $period['mode'] === 'quarter' ? $period['quarter'] : null;
        $filterFrom    = $period !== null && $period['mode'] === 'range'   ? $period['from']    : null;
        $filterTo      = $period !== null && $period['mode'] === 'range'   ? $period['to']      : null;
        $periodMode    = $period !== null ? ($period['mode'] ?? 'all') : 'all';

        return view('clients.show', compact(
            'client', 'orders', 'payments', 'events', 'filteredEvents',
            'totalBilled', 'totalPaid', 'netBalance', 'totalPieces',
            'period', 'periodMode', 'openingBalance',
            'periodBilled', 'periodPaid', 'periodPieces',
            'bsMonthOptions', 'quarterOptions',
            'filterMonth', 'filterQuarter', 'filterFrom', 'filterTo',
        ));
    }

    // ──────────────────────────────────────────────
    // Period resolution (shared by show + exports)
    // ──────────────────────────────────────────────

    /**
     * Resolve the request's period filter into an AD date range.
     * Returns null for all-time, otherwise:
     * ['mode' => month|quarter|range, 'start', 'end', 'label', + mode-specific keys]
     */
    private function resolvePeriod(Request $request): ?array
    {
        // Legacy: ?month=YYYY-MM without explicit period param
        $mode = $request->input('period', $request->input('month') ? 'month' : 'all');

        switch ($mode) {
            case 'month':
                $month = $request->input('month');
                if (! $month || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
                    return null;
                }
                [$s, $e] = NepaliDate::bsMonthToAdRange($month);
                return ['mode' => 'month', 'start' => $s, 'end' => $e,
                        'label' => NepaliDate::monthLabel($month), 'month' => $month];

            case 'quarter':
                $q = $request->input('quarter');
                if (! $q || ! preg_match('/^(\d{4})-Q([1-4])$/', $q, $m)) {
                    return null;
                }
                [$s, $e] = NepaliDate::bsQuarterToAdRange((int) $m[1], (int) $m[2]);
                return ['mode' => 'quarter', 'start' => $s, 'end' => $e,
                        'label' => NepaliDate::quarterLabel((int) $m[1], (int) $m[2]), 'quarter' => $q];

            case 'range':
                $from = $request->input('from');
                $to   = $request->input('to');
                if (! $from || ! $to) {
                    return null;
                }
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                return ['mode' => 'range', 'start' => $from, 'end' => $to,
                        'label' => \Carbon\Carbon::parse($from)->format('d M Y') . ' – ' . \Carbon\Carbon::parse($to)->format('d M Y'),
                        'from' => $from, 'to' => $to];

            default:
                return null;
        }
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes'   => 'nullable|string|max:2000',
        ]);

        $client->update($data);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Client updated.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Client deleted.');
    }

    /**
     * JSON autocomplete endpoint: returns matching clients for the order form.
     */
    public function autocomplete(Request $request): \Illuminate\Http\JsonResponse
    {
        $term = $request->input('q', '');

        $clients = Client::where('name', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'phone']);

        return response()->json($clients);
    }

    // ──────────────────────────────────────────────
    // Exports
    // ──────────────────────────────────────────────

    public function exportXlsx(Client $client, Request $request): BinaryFileResponse
    {
        $period = $this->resolvePeriod($request);

        $filename = 'ledger-' . str($client->name)->slug() . '-' . now()->format('Ymd')
            . ($period ? '-' . $period['start'] . '_' . $period['end'] : '-all')
            . '.xlsx';

        return Excel::download(
            new ClientLedgerExport($client, $period['start'] ?? null, $period['end'] ?? null),
            $filename
        );
    }

    public function exportPdf(Client $client, Request $request): Response
    {
        $orders   = $client->orders()->with(['bill', 'stageLogs'])->orderBy('order_date')->orderBy('id')->get();
        $payments = $client->payments()->orderBy('payment_date')->orderBy('id')->get();

        $totalBilled = $orders->sum(fn ($o) => optional($o->bill)->amount ?? 0);
        $totalPaid   = $payments->sum('amount');
        $netBalance  = $totalBilled - $totalPaid;

        // Full event stream with running balance
        $events = collect();
        foreach ($orders as $order) {
            $events->push([
                'type'     => 'order',
                'sort_key' => $order->order_date->format('Y-m-d') . '-A-' . $order->id,
                'date'     => $order->order_date->format('Y-m-d'),
                'order'    => $order,
                'debit'    => optional($order->bill)->amount ?? 0,
                'credit'   => 0,
            ]);
        }
        foreach ($payments as $payment) {
            $events->push([
                'type'     => 'payment',
                'sort_key' => $payment->payment_date->format('Y-m-d') . '-B-' . $payment->id,
                'date'     => $payment->payment_date->format('Y-m-d'),
                'payment'  => $payment,
                'debit'    => 0,
                'credit'   => $payment->amount,
            ]);
        }
        $events = $events->sortBy('sort_key')->values();
        $running = 0;
        $events = $events->map(function ($event) use (&$running) {
            $running += $event['debit'] - $event['credit'];
            $event['running_balance'] = $running;
            return $event;
        });

        // Apply the period filter
        $period = $this->resolvePeriod($request);
        $openingBalance = 0;
        if ($period !== null) {
            $before = $events->filter(fn ($e) => $e['date'] < $period['start']);
            $openingBalance = $before->last()['running_balance'] ?? 0;
            $events = $events->filter(
                fn ($e) => $e['date'] >= $period['start'] && $e['date'] <= $period['end']
            )->values();
        }

        $pdf = Pdf::loadView('clients.ledger-pdf', compact(
            'client', 'events', 'totalBilled', 'totalPaid', 'netBalance', 'period', 'openingBalance'
        ))->setPaper('a4', 'landscape');

        $filename = 'ledger-' . str($client->name)->slug() . '-' . now()->format('Ymd')
            . ($period ? '-' . $period['start'] . '_' . $period['end'] : '-all')
            . '.pdf';

        return $pdf->download($filename);
    }
}

<?php

namespace App\Http\Controllers;

use App\Helpers\NepaliDate;
use App\Models\Bill;
use App\Models\Client;
use App\Models\ClientPayment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BillingDashboardController extends Controller
{
    public function index(Request $request): View
    {
        // ── Period selection ──────────────────────────────────
        // Defaults to the current BS month. The user can pick any BS month.
        $todayBS   = NepaliDate::toArray(now());
        $defaultKey = $todayBS['year'] . '-' . str_pad($todayBS['month'], 2, '0', STR_PAD_LEFT);
        $filterKey  = $request->input('month', $defaultKey); // "2082-03"

        // Build BS-month dropdown options: last 12 BS months + any older months
        // that have data, so the list is always useful.
        $monthOptions = $this->buildMonthOptions($filterKey);

        // ── AD date range for the selected BS month ───────────
        // We convert the first and last day of the BS month to AD to
        // scope SQL queries — no in-memory filtering for aggregates.
        [$adStart, $adEnd] = $this->bsMonthToAdRange($filterKey);

        // ── All-time headline stats ───────────────────────────
        $allTimeBilled      = (float) Bill::sum('amount');
        $allTimeCollected   = (float) ClientPayment::sum('amount');
        $allTimeBalance     = $allTimeBilled - $allTimeCollected;
        $clientCount        = Client::count();
        $clientsWithBalance = Client::whereHas('orders.bill', fn ($q) => $q->where('amount', '>', 0))
            ->get()
            ->filter(function (Client $c) {
                $billed  = $c->bills()->sum('amount');
                $paid    = $c->payments()->sum('amount');
                return ($billed - $paid) > 0;
            })
            ->count();

        // ── Period stats (selected BS month) ─────────────────
        $periodBilled    = (float) Bill::whereHas('order', fn ($q) =>
                                $q->whereBetween('order_date', [$adStart, $adEnd]))
                            ->sum('amount');

        $periodCollected = (float) ClientPayment::whereBetween('payment_date', [$adStart, $adEnd])
                            ->sum('amount');

        $periodPieces    = (int) Order::whereNotNull('client_id')
                            ->whereBetween('order_date', [$adStart, $adEnd])
                            ->sum('quantity');

        $periodOrders    = Order::whereNotNull('client_id')
                            ->whereBetween('order_date', [$adStart, $adEnd])
                            ->count();

        // ── Top debtors (outstanding balance, highest first) ─
        // Load all clients with their bills and payments, compute net,
        // then sort in PHP (avoids a complex SQL hasManyThrough aggregate).
        $allClients = Client::with(['orders.bill', 'payments'])->get();

        $clientBalances = $allClients->map(function (Client $c) {
            $billed  = $c->orders->sum(fn ($o) => optional($o->bill)->amount ?? 0);
            $paid    = $c->payments->sum('amount');
            $balance = $billed - $paid;
            $pieces  = $c->orders->sum('quantity');
            return [
                'client'       => $c,
                'billed'       => $billed,
                'paid'         => $paid,
                'balance'      => $balance,
                'order_count'  => $c->orders->count(),
                'pieces'       => $pieces,
            ];
        });

        // Top 10 debtors — positive balance = they owe us
        $topDebtors = $clientBalances
            ->filter(fn ($r) => $r['balance'] > 0)
            ->sortByDesc('balance')
            ->take(10)
            ->values();

        // Clients in credit (they've overpaid) — worth knowing
        $clientsInCredit = $clientBalances
            ->filter(fn ($r) => $r['balance'] < 0)
            ->sortBy('balance')   // most credit first (most negative)
            ->take(5)
            ->values();

        // Top 10 clients by total billed (revenue)
        $topByRevenue = $clientBalances
            ->filter(fn ($r) => $r['billed'] > 0)
            ->sortByDesc('billed')
            ->take(10)
            ->values();

        // ── Recent payments (last 15 across all clients) ──────
        $recentPayments = ClientPayment::with('client', 'recorder')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        // ── Period payments breakdown by method ──────────────
        $paymentsByMethod = ClientPayment::whereBetween('payment_date', [$adStart, $adEnd])
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as cnt')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        // ── Monthly trend: last 6 BS months ──────────────────
        $trend = $this->buildTrend(6);

        return view('billing.dashboard', compact(
            'filterKey', 'monthOptions',
            'adStart', 'adEnd',
            // All-time
            'allTimeBilled', 'allTimeCollected', 'allTimeBalance',
            'clientCount', 'clientsWithBalance',
            // Period
            'periodBilled', 'periodCollected', 'periodPieces', 'periodOrders',
            // Rankings
            'topDebtors', 'clientsInCredit', 'topByRevenue',
            // Activity
            'recentPayments', 'paymentsByMethod',
            // Trend
            'trend',
        ));
    }

    // ── Helpers ───────────────────────────────────────────────

    /**
     * Convert a BS month key ("2082-03") to an AD date range [startDate, endDate].
     * We step through every day of the BS month to find the AD boundaries.
     * Since a BS month spans ~29–32 AD days and always crosses exactly one or two
     * AD months, we can determine the range by converting the 1st and last day of
     * the BS month. The last day is found via the package's month-length data.
     */
    private function bsMonthToAdRange(string $bsMonthKey): array
    {
        [$bsYear, $bsMonth] = array_map('intval', explode('-', $bsMonthKey));

        $bsMonthPadded = str_pad($bsMonth, 2, '0', STR_PAD_LEFT);

        // Convert BS 1st of month → AD using zero-padded Y-m-d format
        $adStart = \Anuzpandey\LaravelNepaliDate\LaravelNepaliDate::from(
            "{$bsYear}-{$bsMonthPadded}-01", 'Y-m-d', 'np'
        )->toEnglishDate('Y-m-d');

        // Find last day: walk forward from adStart until BS month changes
        $adCursor = Carbon::parse($adStart);
        $adEnd    = $adCursor->copy();

        for ($d = 1; $d <= 32; $d++) {
            $testAD = Carbon::parse($adStart)->addDays($d);
            $testBS = NepaliDate::toArray($testAD);
            if ($testBS['month'] !== $bsMonth || $testBS['year'] !== $bsYear) {
                break;
            }
            $adEnd = $testAD;
        }

        return [$adStart, $adEnd->toDateString()];
    }

    /**
     * Build the BS month dropdown covering last 12 BS months
     * plus ensuring the currently selected key is included.
     */
    private function buildMonthOptions(string $selectedKey): array
    {
        $options = [];

        $todayBS = NepaliDate::toArray(now());
        $year    = $todayBS['year'];
        $month   = $todayBS['month'];

        for ($i = 0; $i < 12; $i++) {
            $m = $month - $i;
            $y = $year;
            if ($m <= 0) {
                $m += 12;
                $y -= 1;
            }
            $key = $y . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
            $options[$key] = NepaliDate::monthLabel($key);
        }

        // Ensure selected key is present even if older than 12 months
        if (! isset($options[$selectedKey])) {
            $options[$selectedKey] = NepaliDate::monthLabel($selectedKey);
            krsort($options);
        }

        return $options;
    }

    /**
     * Build a 6-month trend array: each entry has the BS month label,
     * billed amount, and collected amount.
     */
    private function buildTrend(int $months): array
    {
        $trend   = [];
        $todayBS = NepaliDate::toArray(now());
        $year    = $todayBS['year'];
        $month   = $todayBS['month'];

        for ($i = $months - 1; $i >= 0; $i--) {
            $m = $month - $i;
            $y = $year;
            if ($m <= 0) {
                $m += 12;
                $y -= 1;
            }
            $key = $y . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
            [$adStart, $adEnd] = $this->bsMonthToAdRange($key);

            $billed    = (float) Bill::whereHas('order', fn ($q) =>
                            $q->whereBetween('order_date', [$adStart, $adEnd]))->sum('amount');
            $collected = (float) ClientPayment::whereBetween('payment_date', [$adStart, $adEnd])->sum('amount');

            $trend[] = [
                'key'       => $key,
                'label'     => NepaliDate::monthLabel($key),
                'billed'    => $billed,
                'collected' => $collected,
            ];
        }

        return $trend;
    }
}

<?php

namespace App\Http\Controllers;

use App\Modules\Account\Services\FinanceSummary;
use App\Modules\Account\Services\Ledger;
use App\Modules\User\Models\Member;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Dashboard. Every money figure comes from FinanceSummary (one movement per transaction, no
     * double counting) for the chosen period; account balances come from Ledger.
     */
    public function index(Request $request)
    {
        [$from, $to, $periodLabel, $periodError] = $this->period($request);
        // Balances are "as of" the end of the period, never a date in the future.
        $asOf = $to && $to < date('Y-m-d') ? $to : null;

        $summary = FinanceSummary::summary($from, $to);
        $series = FinanceSummary::series($from, $to);

        $accounts = Ledger::balances(false, $asOf);
        $accountsReady = $accounts->isNotEmpty() && $accounts->every(fn ($a) => $a['balance'] !== null);
        $byType = fn ($type) => round($accounts->filter(fn ($a) => $a['account']->type === $type)->sum('balance'), 2);
        $balances = [
            'bank'  => $byType('Bank'),
            'cash'  => $byType('Cash'),
            'fdr'   => $byType('FDR'),
            'total' => round($accounts->sum('balance'), 2),
        ];

        $firstDate = FinanceSummary::movements()->first()['date'] ?? date('Y-m-d');
        $years = range((int) date('Y'), (int) substr($firstDate, 0, 4));

        $totalMember = Member::where('status', 'active')->count();
        $allMember = Member::where('status', 'active')->latest()->get();

        return view('backend.admin.index', compact(
            'from', 'to', 'asOf', 'periodLabel', 'periodError', 'years',
            'summary', 'series', 'accounts', 'accountsReady', 'balances',
            'totalMember', 'allMember'
        ));
    }

    /** [from, to, label, error] from ?from=&to= (Y-m-d). Both empty = all time. */
    private function period(Request $request)
    {
        $parse = function ($v) {
            if ($v === null || $v === '') {
                return null;
            }
            if (!is_string($v)) {
                return false;
            }
            $d = \DateTime::createFromFormat('!Y-m-d', $v);
            return $d && $d->format('Y-m-d') === $v ? $v : false;
        };
        $from = $parse($request->query('from'));
        $to = $parse($request->query('to'));

        if ($from === false || $to === false) {
            return [null, null, 'All time', 'That date is not valid; showing all time.'];
        }
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $fmt = fn ($d) => date('d M Y', strtotime($d));
        if (!$from && !$to) {
            $label = 'All time';
        } elseif ($from && $to && substr($from, 5) === '01-01' && substr($to, 5) === '12-31' && substr($from, 0, 4) === substr($to, 0, 4)) {
            $label = 'Year ' . substr($from, 0, 4);
        } elseif ($from && $to) {
            $label = $fmt($from) . ' to ' . $fmt($to);
        } elseif ($from) {
            $label = 'From ' . $fmt($from);
        } else {
            $label = 'Up to ' . $fmt($to);
        }

        return [$from, $to, $label, null];
    }
}

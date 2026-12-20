<?php

namespace App\Modules\Account\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Every money movement of the society as one stream, each tagged with a reporting category, and
 * the dashboard / report figures built from it. Nothing is counted twice: each record becomes
 * exactly one movement, except a member exit: profit paid, deposits refunded, and its 50% profit
 * deduction shown gross (out as part of their profit share, back in as a leave fee, net zero). And
 * transfers between the society's own accounts are left out (they move money, not change it).
 *
 * The sum of every movement up to a date is the overall balance on that date; up to today it
 * equals Ledger::netCash() (the dashboard's Net Cash).
 */
class FinanceSummary
{
    /** Reporting categories, in display order, with the group each belongs to. */
    public const CATEGORIES = [
        'Member Deposits'     => 'capital_in',
        'Bank Interest'       => 'income',
        'Investment Return'   => 'income',
        'Other Income'        => 'income',
        'Registration Fees'   => 'income',
        'Leave Fees'          => 'income',
        'Bank Charges'        => 'expense',
        'Tax / Excise Duty'   => 'expense',
        'Operating Expenses'  => 'expense',
        'Member Withdrawals'  => 'capital_out',
        'Deposit Refunds'     => 'capital_out',
        'Investments'         => 'investment',
    ];

    public const GROUPS = [
        'capital_in'  => 'Member deposits (capital in)',
        'income'      => 'Income',
        'expense'     => 'Expenses',
        'capital_out' => 'Paid to members who left (capital out)',
        'investment'  => 'Invested in projects',
    ];

    /**
     * All movements, oldest first: [date, category, group, amount (+ in / - out), source, id,
     * description, account_id].
     */
    public static function movements()
    {
        // Cached with the dashboard totals: models using ClearsDashboardCache forget this key on save.
        $cached = Cache::get('dashboard_totals');
        if (!is_array($cached) || ($cached['version'] ?? 0) !== 4) {
            $cached = ['version' => 4, 'rows' => self::build()];
            Cache::put('dashboard_totals', $cached, 300);
        }
        return collect($cached['rows']);
    }

    private static function build()
    {
        $rows = [];
        $push = function ($date, $category, $amount, $source, $id, $desc, $accountId) use (&$rows) {
            if (!$date || abs($amount) < 0.005) {
                return;
            }
            $rows[] = [
                'date' => substr($date, 0, 10), 'category' => $category, 'group' => self::CATEGORIES[$category],
                'amount' => round($amount, 2), 'source' => $source, 'id' => $id, 'description' => $desc,
                'account_id' => $accountId,
            ];
        };

        // Deposits: refunded ones were real money in when paid; the refund is a separate movement.
        $deposits = DB::table('deposite')->leftJoin('member', 'member.id', '=', 'deposite.member_id')
            ->whereIn('deposite.status', ['active', 'refunded'])
            ->get(['deposite.id', 'deposite.payment_date', 'deposite.type', 'deposite.month', 'deposite.year',
                   'deposite.amount', 'deposite.account_id', 'member.name']);
        foreach ($deposits as $d) {
            $push($d->payment_date, $d->type === 'Registration' ? 'Registration Fees' : 'Member Deposits',
                (float) $d->amount, 'deposit', $d->id,
                trim("{$d->name} - {$d->type} {$d->month} {$d->year}"), $d->account_id);
        }

        $bankCat = [
            'Bank Interest' => 'Bank Interest', 'Investment Return' => 'Investment Return',
            'Other Income' => 'Other Income', 'Fee Income' => 'Leave Fees',
            'Bank Charge' => 'Bank Charges', 'Tax / Excise Duty' => 'Tax / Excise Duty',
        ];
        foreach (DB::table('bankprofitexpense')->where('status', 'active')->get() as $b) {
            $profit = $b->type === 'Profit';
            $cat = $bankCat[$b->category] ?? ($profit ? 'Other Income' : 'Bank Charges');
            $push($b->ex_date, $cat, $profit ? (float) $b->amount : -(float) $b->amount, 'bank', $b->id, $b->name, $b->account_id);
        }

        foreach (DB::table('expense')->where('status', 'active')->get() as $e) {
            $push($e->ex_date, $e->category === 'Member Payout' ? 'Member Withdrawals' : 'Operating Expenses',
                -(float) $e->amount, 'expense', $e->id, $e->name, $e->account_id);
        }

        $investments = DB::table('investments')->leftJoin('projects', 'projects.id', '=', 'investments.project_id')
            ->where('investments.status', 'active')
            ->get(['investments.*', 'projects.name as project']);
        foreach ($investments as $i) {
            $push($i->investment_date, 'Investments', -(float) $i->amount, 'investment', $i->id,
                trim(($i->project ?? '') . ' - ' . $i->name, ' -'), $i->account_id);
        }

        foreach (DB::table('member_exits')->where('status', 'active')->get() as $x) {
            $push($x->exit_date, 'Member Withdrawals', -(float) $x->profit_paid, 'exit', $x->id,
                "{$x->member_name} - profit paid", $x->account_id);
            // The 50% of profit a leaving member gives up is shown gross: their full profit share goes
            // out, and the deducted half comes back as a leave fee. The two cancel, so the balance is
            // unchanged; profit sharing counts the same deduction as income of the leave year.
            $push($x->exit_date, 'Member Withdrawals', -(float) $x->deduction_amount, 'exit', $x->id,
                "{$x->member_name} - 50% of profit, kept as leave fee", $x->account_id);
            $push($x->exit_date, 'Leave Fees', (float) $x->deduction_amount, 'exit', $x->id,
                "{$x->member_name} - 50% profit deduction", $x->account_id);
            if ($x->deposits_retained) {
                $push($x->exit_date, 'Deposit Refunds', -(float) $x->total_deposit, 'exit', $x->id,
                    "{$x->member_name} - deposits refunded", $x->account_id);
            } else {
                // Older exits deleted the deposits including the registration fee the society kept.
                $push($x->exit_date, 'Registration Fees', (float) $x->registration_fee, 'exit', $x->id,
                    "{$x->member_name} - registration fee kept", $x->account_id);
            }
        }

        usort($rows, fn ($a, $b) => [$a['date'], $a['source'], $a['id']] <=> [$b['date'], $b['source'], $b['id']]);
        return $rows;
    }

    /** Balance at the end of $date (null = everything). */
    public static function balanceAt($date = null, $all = null)
    {
        return round(($all ?? self::movements())->when($date, fn ($c) => $c->where('date', '<=', $date))->sum('amount'), 2);
    }

    /** Movements dated from $from to $to inclusive (either may be null). */
    public static function between($from, $to, $all = null)
    {
        return ($all ?? self::movements())
            ->when($from, fn ($c) => $c->where('date', '>=', $from))
            ->when($to, fn ($c) => $c->where('date', '<=', $to))
            ->values();
    }

    /**
     * Figures for a period: per category, per group, the dashboard totals, and the opening and
     * closing balance.
     */
    public static function summary($from, $to)
    {
        $all = self::movements();
        $rows = self::between($from, $to, $all);
        $byCat = [];
        foreach (self::CATEGORIES as $cat => $group) {
            $byCat[$cat] = round(abs($rows->where('category', $cat)->sum('amount')), 2);
        }
        $group = fn ($g) => round(array_sum(array_intersect_key($byCat, array_filter(self::CATEGORIES, fn ($x) => $x === $g))), 2);

        $opening = $from ? self::balanceAt(date('Y-m-d', strtotime($from . ' -1 day')), $all) : 0.0;
        $change = round($rows->sum('amount'), 2);

        $t = [
            'memberDeposits'   => $byCat['Member Deposits'],
            'bankProfit'       => $byCat['Bank Interest'],
            'investmentReturn' => $byCat['Investment Return'],
            'otherIncome'      => $byCat['Other Income'],
            'fees'             => round($byCat['Registration Fees'] + $byCat['Leave Fees'], 2),
            'bankExpenses'     => round($byCat['Bank Charges'] + $byCat['Tax / Excise Duty'], 2),
            'otherExpenses'    => $byCat['Operating Expenses'],
            'totalIncome'      => $group('income'),
            'totalExpenses'    => $group('expense'),
            'withdrawals'      => $group('capital_out'),
            'investments'      => $group('investment'),
        ];
        $t['netSurplus'] = round($t['totalIncome'] - $t['totalExpenses'], 2);

        return [
            'byCategory' => $byCat,
            'totals'     => $t,
            'opening'    => $opening,
            'change'     => $change,
            'closing'    => round($opening + $change, 2),
            'count'      => $rows->count(),
        ];
    }

    /**
     * Per month (or per year for long ranges) in [from, to]: deposits, income, expenses,
     * withdrawals, investments, net change and closing balance. Buckets with no movement are
     * included so charts have an even time axis.
     */
    public static function series($from, $to)
    {
        $all = self::movements();
        $from = $from ?: ($all->first()['date'] ?? date('Y-m-d'));
        $to = $to ?: date('Y-m-d');
        $months = (int) ((strtotime($to) - strtotime($from)) / 86400 / 30.44);
        $yearly = $months > 24;

        $buckets = [];
        $cursor = strtotime(date($yearly ? 'Y-01-01' : 'Y-m-01', strtotime($from)));
        while ($cursor <= strtotime($to)) {
            $key = date($yearly ? 'Y' : 'Y-m', $cursor);
            $buckets[$key] = [
                'label' => $yearly ? $key : date('M Y', $cursor), 'key' => $key,
                'deposits' => 0.0, 'income' => 0.0, 'expense' => 0.0, 'withdrawals' => 0.0,
                'investment' => 0.0, 'change' => 0.0,
            ];
            $cursor = strtotime($yearly ? '+1 year' : '+1 month', $cursor);
        }

        foreach (self::between($from, $to, $all) as $m) {
            $key = substr($m['date'], 0, $yearly ? 4 : 7);
            if (!isset($buckets[$key])) {
                continue;
            }
            $field = ['capital_in' => 'deposits', 'income' => 'income', 'expense' => 'expense',
                      'capital_out' => 'withdrawals', 'investment' => 'investment'][$m['group']];
            $buckets[$key][$field] += abs($m['amount']);
            $buckets[$key]['change'] += $m['amount'];
        }

        $balance = self::balanceAt(date('Y-m-d', strtotime($from . ' -1 day')), $all);
        foreach ($buckets as &$b) {
            foreach (['deposits', 'income', 'expense', 'withdrawals', 'investment', 'change'] as $f) {
                $b[$f] = round($b[$f], 2);
            }
            $balance = round($balance + $b['change'], 2);
            $b['closing'] = $balance;
        }
        unset($b);

        return ['yearly' => $yearly, 'rows' => array_values($buckets)];
    }
}

<?php

namespace App\Modules\Account\Services;

use App\Modules\Account\Models\Account;
use Illuminate\Support\Facades\DB;

/**
 * The one place that says how money moves in and out of an account. Account balances, account
 * statements and the reconciliation figures all come from here, so they can't disagree.
 *
 * Money in : deposits (active, and refunded ones: they were paid in), bank Profit entries,
 *            transfers to the account.
 * Money out: expenses, bank Expense entries, investments, payouts to members who left,
 *            transfers from the account.
 * Only records linked to the account (account_id) and dated after its opening_date count; the
 * opening balance already contains everything before.
 */
class Ledger
{
    /**
     * Each source of money movements: [label, base query, date column, amount SQL (+ in / - out),
     * description SQL, account column]. Transfers are handled separately (two accounts per row).
     */
    private static function sources()
    {
        return [
            'deposit' => [
                'label' => 'Deposits',
                'query' => fn () => DB::table('deposite')->leftJoin('member', 'member.id', '=', 'deposite.member_id')
                    ->whereIn('deposite.status', ['active', 'refunded']),
                'table' => 'deposite', 'date' => 'deposite.payment_date',
                'amount' => 'deposite.amount',
                'desc' => "CONCAT('Deposit: ', COALESCE(member.name, '?'), ' (', COALESCE(deposite.type, ''), ' ', COALESCE(deposite.month, ''), ' ', COALESCE(deposite.year, ''), ')')",
            ],
            'expense' => [
                'label' => 'Expenses',
                'query' => fn () => DB::table('expense')->where('expense.status', 'active'),
                'table' => 'expense', 'date' => 'expense.ex_date',
                'amount' => '-expense.amount',
                'desc' => "CONCAT(expense.category, ': ', expense.name)",
            ],
            'bank' => [
                'label' => 'Bank profit / expense',
                'query' => fn () => DB::table('bankprofitexpense')->where('bankprofitexpense.status', 'active'),
                'table' => 'bankprofitexpense', 'date' => 'bankprofitexpense.ex_date',
                'amount' => "IF(bankprofitexpense.type = 'Profit', bankprofitexpense.amount, -bankprofitexpense.amount)",
                'desc' => "CONCAT(COALESCE(bankprofitexpense.category, bankprofitexpense.type), ': ', bankprofitexpense.name)",
            ],
            'investment' => [
                'label' => 'Investments',
                'query' => fn () => DB::table('investments')->leftJoin('projects', 'projects.id', '=', 'investments.project_id')
                    ->where('investments.status', 'active'),
                'table' => 'investments', 'date' => 'investments.investment_date',
                'amount' => '-investments.amount',
                'desc' => "CONCAT('Investment: ', COALESCE(projects.name, '?'), ' - ', investments.name)",
            ],
            'exit' => [
                'label' => 'Member exit payouts',
                'query' => fn () => DB::table('member_exits')->where('member_exits.status', 'active'),
                'table' => 'member_exits', 'date' => 'member_exits.exit_date',
                // New exits pay back the deposits too; older ones (deposits deleted) only record profit paid.
                'amount' => '-IF(member_exits.deposits_retained, COALESCE(member_exits.paid_amount, 0), member_exits.profit_paid)',
                'desc' => "CONCAT('Payout to leaving member: ', COALESCE(member_exits.member_name, '?'))",
            ],
        ];
    }

    /**
     * Movements of one account dated after $after (exclusive) up to $until (inclusive), oldest
     * first, each as [date, source, id, description, in, out].
     */
    public static function movements($accountId, $after = null, $until = null)
    {
        $rows = collect();

        foreach (self::sources() as $key => $s) {
            $q = ($s['query'])()
                ->where($s['table'] . '.account_id', $accountId)
                ->when($after, fn ($q) => $q->where($s['date'], '>', $after))
                ->when($until, fn ($q) => $q->where($s['date'], '<=', $until))
                ->select(
                    DB::raw($s['date'] . ' as date'),
                    DB::raw($s['table'] . '.id as id'),
                    DB::raw($s['desc'] . ' as description'),
                    DB::raw($s['amount'] . ' as amount')
                );
            foreach ($q->get() as $r) {
                $rows->push(self::line($r->date, $key, $r->id, $r->description, (float) $r->amount));
            }
        }

        $transfers = DB::table('account_transfers as t')
            ->join('accounts as f', 'f.id', '=', 't.from_account_id')
            ->join('accounts as o', 'o.id', '=', 't.to_account_id')
            ->where('t.status', 'active')
            ->where(fn ($q) => $q->where('t.from_account_id', $accountId)->orWhere('t.to_account_id', $accountId))
            ->when($after, fn ($q) => $q->where('t.transfer_date', '>', $after))
            ->when($until, fn ($q) => $q->where('t.transfer_date', '<=', $until))
            ->select('t.id', 't.transfer_date', 't.amount', 't.from_account_id', 't.note', 'f.name as from_name', 'o.name as to_name')
            ->get();
        foreach ($transfers as $t) {
            $out = (int) $t->from_account_id === (int) $accountId;
            $rows->push(self::line(
                $t->transfer_date, 'transfer', $t->id,
                $out ? "Transfer to {$t->to_name}" : "Transfer from {$t->from_name}",
                $out ? -(float) $t->amount : (float) $t->amount
            ));
        }

        $order = ['transfer' => 0, 'deposit' => 1, 'bank' => 2, 'expense' => 3, 'investment' => 4, 'exit' => 5];
        return $rows->sort(fn ($a, $b) => [$a['date'], $order[$a['source']], $a['id']] <=> [$b['date'], $order[$b['source']], $b['id']])
            ->values();
    }

    private static function line($date, $source, $id, $description, $amount)
    {
        return [
            'date' => $date, 'source' => $source, 'id' => $id, 'description' => $description,
            'in' => $amount > 0 ? $amount : 0.0, 'out' => $amount < 0 ? -$amount : 0.0,
        ];
    }

    /**
     * Balance of every account at the end of $until (default: everything recorded). balance is null
     * until the account has an opening date, and for an $until before that date.
     * Returns a collection of [account, opening, in, out, balance].
     */
    public static function balances($includeInactive = false, $until = null)
    {
        return Account::when(!$includeInactive, fn ($q) => $q->where('status', 'active'))->orderBy('id')->get()
            ->map(function (Account $a) use ($until) {
                if (!$a->opening_date || ($until && $until < $a->opening_date->format('Y-m-d'))) {
                    return ['account' => $a, 'opening' => null, 'in' => null, 'out' => null, 'balance' => null];
                }
                $m = self::movements($a->id, $a->opening_date->format('Y-m-d'), $until);
                $in = round($m->sum('in'), 2);
                $out = round($m->sum('out'), 2);
                return [
                    'account' => $a, 'opening' => $a->opening_balance, 'in' => $in, 'out' => $out,
                    'balance' => round($a->opening_balance + $in - $out, 2),
                ];
            });
    }

    /**
     * Records that should be linked to an account but aren't: dated after the earliest opening
     * date and with no account_id. Returns [label => count]; empty when nothing is missing or no
     * account has an opening date yet.
     */
    public static function unassigned()
    {
        $since = Account::where('status', 'active')->whereNotNull('opening_date')->min('opening_date');
        if (!$since) {
            return [];
        }
        $out = [];
        foreach (self::sources() as $s) {
            $n = ($s['query'])()->whereNull($s['table'] . '.account_id')->where($s['date'], '>', $since)->count();
            if ($n) {
                $out[$s['label']] = $n;
            }
        }
        return $out;
    }

    /**
     * Overall balance from every record since the start, whatever account it is in (same formula
     * as the dashboard's Net Cash). When every account has an opening balance and every record is
     * linked, this should equal the sum of the account balances.
     */
    public static function netCash()
    {
        $sum = fn ($table, $where) => (float) DB::table($table)->where($where)->sum('amount');
        return round(
            $sum('deposite', ['status' => 'active'])
            - $sum('expense', ['status' => 'active'])
            + $sum('bankprofitexpense', ['status' => 'active', 'type' => 'Profit'])
            - $sum('bankprofitexpense', ['status' => 'active', 'type' => 'Expense'])
            - $sum('investments', ['status' => 'active'])
            - (float) DB::table('member_exits')->where('status', 'active')->sum('profit_paid')
            + (float) DB::table('member_exits')->where('status', 'active')->where('deposits_retained', false)->sum('registration_fee'),
            2
        );
    }

    /**
     * Book balance of an account at the end of $date: opening balance plus everything linked to it
     * after the opening date up to $date. Null when it has no opening balance or $date is before it.
     */
    public static function balanceAt(Account $account, $date)
    {
        if (!$account->opening_date || $date < $account->opening_date->format('Y-m-d')) {
            return null;
        }
        $m = self::movements($account->id, $account->opening_date->format('Y-m-d'), $date);
        return round($account->opening_balance + $m->sum('in') - $m->sum('out'), 2);
    }

    /** [source key => label] of the records that carry an account_id. */
    public static function sourceLabels()
    {
        return array_map(fn ($s) => $s['label'], self::sources());
    }

    /** Records with no account dated from $from to $to (inclusive), per source: [key => count]. */
    public static function unlinkedCounts($from, $to)
    {
        $out = [];
        foreach (self::sources() as $key => $s) {
            $out[$key] = ($s['query'])()->whereNull($s['table'] . '.account_id')
                ->when($from, fn ($q) => $q->where($s['date'], '>=', $from))
                ->when($to, fn ($q) => $q->where($s['date'], '<=', $to))
                ->count();
        }
        return $out;
    }

    /**
     * Link every record of the given sources that has no account and is dated from $from to $to
     * to $accountId. Records already linked are never changed. Returns [key => rows updated].
     */
    public static function linkUnassigned($accountId, array $keys, $from, $to)
    {
        $done = [];
        foreach (self::sources() as $key => $s) {
            if (!in_array($key, $keys, true)) {
                continue;
            }
            $ids = ($s['query'])()->whereNull($s['table'] . '.account_id')
                ->when($from, fn ($q) => $q->where($s['date'], '>=', $from))
                ->when($to, fn ($q) => $q->where($s['date'], '<=', $to))
                ->pluck($s['table'] . '.id');
            $done[$key] = $ids->isEmpty() ? 0 : DB::table($s['table'])->whereIn('id', $ids)->whereNull('account_id')
                ->update(['account_id' => $accountId, 'updated_by' => auth()->id(), 'updated_at' => now()]);
        }
        return $done;
    }
}

<?php

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\Account;
use App\Modules\Account\Models\AccountReconciliation;
use App\Modules\Account\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Bank reconciliation: compare the balance on a statement with the book balance (Ledger) on the
 * same date, find months with no bank entries, and link old records to the account.
 */
class ReconcileController extends Controller
{
    public function show(Request $request, $id)
    {
        $account = Account::findOrFail($id);
        $ModuleTitle = 'Accounts';
        $pageTitle = 'Reconcile: ' . $account->name;

        $checks = AccountReconciliation::where('account_id', $account->id)->orderByDesc('statement_date')->get()
            ->map(function ($r) use ($account) {
                $book = Ledger::balanceAt($account, $r->statement_date->format('Y-m-d'));
                return ['row' => $r, 'book' => $book, 'difference' => $book === null ? null : round($r->statement_balance - $book, 2)];
            });

        // Month by month: bank entries and other money linked to this account, so gaps stand out.
        $since = $request->query('since');
        $since = is_string($since) && preg_match('/^\d{4}-\d{2}$/', $since) ? $since : '2023-01';
        $bank = DB::table('bankprofitexpense')->where('status', 'active')->where('account_id', $account->id)
            ->where('ex_date', '>=', $since . '-01')
            ->selectRaw("DATE_FORMAT(ex_date, '%Y-%m') ym, type, category, SUM(amount) total, COUNT(*) n")
            ->groupBy('ym', 'type', 'category')->get();
        $months = [];
        for ($t = strtotime($since . '-01'); $t <= time(); $t = strtotime('+1 month', $t)) {
            $months[date('Y-m', $t)] = ['label' => date('M Y', $t), 'interest' => 0.0, 'otherIncome' => 0.0, 'charges' => 0.0, 'entries' => 0];
        }
        foreach ($bank as $b) {
            if (!isset($months[$b->ym])) {
                continue;
            }
            $key = $b->type === 'Expense' ? 'charges' : ($b->category === 'Bank Interest' ? 'interest' : 'otherIncome');
            $months[$b->ym][$key] += (float) $b->total;
            $months[$b->ym]['entries'] += $b->n;
        }
        $months = array_reverse($months, true);

        // Unlinked records that should belong to some account: after this account's opening date.
        $linkFrom = $account->opening_date ? $account->opening_date->copy()->addDay()->format('Y-m-d') : null;
        $unlinked = $linkFrom ? Ledger::unlinkedCounts($linkFrom, date('Y-m-d')) : [];
        $sourceLabels = Ledger::sourceLabels();

        return view('Account::account.reconcile', compact(
            'ModuleTitle', 'pageTitle', 'account', 'checks', 'months', 'since', 'linkFrom', 'unlinked', 'sourceLabels'
        ));
    }

    public function store(Request $request, $id)
    {
        $account = Account::findOrFail($id);
        $request->merge(['statement_balance' => str_replace([',', ' '], '', (string) $request->input('statement_balance'))]);
        $data = $request->validate([
            'statement_date'    => 'required|date|before_or_equal:today',
            'statement_balance' => 'required|numeric|min:-9999999999|max:9999999999',
            'note'              => 'nullable|string|max:255',
        ], [
            'statement_balance.numeric' => 'Balance must be a number, e.g. 2,500,000.50.',
        ]);

        DB::beginTransaction();
        try {
            AccountReconciliation::updateOrCreate(
                ['account_id' => $account->id, 'statement_date' => $data['statement_date']],
                ['statement_balance' => $data['statement_balance'], 'note' => $data['note'] ?? null]
            );
            DB::commit();
            Session::flash('message', 'Statement balance saved.');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
        }
        return redirect()->route('admin.account.reconcile', $account->id);
    }

    public function destroy($id, $checkId)
    {
        $check = AccountReconciliation::where('account_id', $id)->findOrFail($checkId);
        $check->delete();
        Session::flash('message', 'Statement balance removed.');
        return redirect()->route('admin.account.reconcile', $id);
    }

    /** Link records with no account (chosen kinds, date range) to this account. */
    public function link(Request $request, $id)
    {
        $account = Account::where('status', 'active')->findOrFail($id);
        $data = $request->validate([
            'sources'   => 'required|array|min:1',
            'sources.*' => 'in:' . implode(',', array_keys(Ledger::sourceLabels())),
            'from'      => 'required|date',
            'to'        => 'required|date|after_or_equal:from|before_or_equal:today',
        ], ['sources.required' => 'Tick at least one kind of record to link.']);

        DB::beginTransaction();
        try {
            $done = Ledger::linkUnassigned($account->id, $data['sources'], $data['from'], $data['to']);
            DB::commit();
            Cache::forget('dashboard_totals');
            $labels = Ledger::sourceLabels();
            $parts = [];
            foreach ($done as $k => $n) {
                $parts[] = $labels[$k] . ': ' . $n;
            }
            Session::flash('message', 'Linked to ' . $account->name . ' - ' . implode(', ', $parts) . '.');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
        }
        return redirect()->route('admin.account.reconcile', $account->id);
    }
}

<?php

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\Account;
use App\Modules\Account\Requests\AccountRequest;
use App\Modules\Account\Services\Ledger;
use DB;
use Illuminate\Http\Request;
use Session;

class AccountController extends Controller
{
    /** Accounts with their balances, and how the total compares with the overall balance. */
    public function index()
    {
        $pageTitle = "Accounts and balances";
        $ModuleTitle = "Accounts";

        $balances = Ledger::balances(true);
        $active = $balances->filter(fn ($b) => $b['account']->status === 'active');
        $allOpeningSet = $active->isNotEmpty() && $active->every(fn ($b) => $b['balance'] !== null);
        $totalBalance = round($active->sum('balance'), 2);
        $netCash = Ledger::netCash();
        $unassigned = Ledger::unassigned();
        // Latest statement balance per account, compared with the book balance on that date.
        $lastChecks = \App\Modules\Account\Models\AccountReconciliation::orderByDesc('statement_date')->get()
            ->unique('account_id')
            ->mapWithKeys(function ($r) {
                $book = Ledger::balanceAt(Account::find($r->account_id), $r->statement_date->format('Y-m-d'));
                return [$r->account_id => ['row' => $r, 'difference' => $book === null ? null : round($r->statement_balance - $book, 2)]];
            });

        return view('Account::account.index', compact(
            'pageTitle', 'ModuleTitle', 'balances', 'allOpeningSet', 'totalBalance', 'netCash', 'unassigned', 'lastChecks'
        ));
    }

    /** Every movement of one account after its opening date, with a running balance. */
    public function statement(Request $request, $id)
    {
        $account = Account::findOrFail($id);
        $pageTitle = "Statement: " . $account->name;
        $ModuleTitle = "Accounts";

        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $request->input('from');
        $to = $request->input('to');

        $lines = collect();
        $openingShown = null;
        if ($account->opening_date) {
            $running = $account->opening_balance;
            $openingShown = $running;
            foreach (Ledger::movements($account->id, $account->opening_date->format('Y-m-d'), $to) as $l) {
                $running = round($running + $l['in'] - $l['out'], 2);
                if ($from && $l['date'] < $from) {
                    $openingShown = $running; // balance brought forward to the start of the range
                    continue;
                }
                $l['balance'] = $running;
                $lines->push($l);
            }
        }
        $closing = $lines->isNotEmpty() ? $lines->last()['balance'] : $openingShown;

        return view('Account::account.statement', compact(
            'pageTitle', 'ModuleTitle', 'account', 'lines', 'openingShown', 'closing', 'from', 'to'
        ));
    }

    public function create()
    {
        $pageTitle = "Add Account";
        $ModuleTitle = "Accounts";
        return view('Account::account.create', compact('pageTitle', 'ModuleTitle'));
    }

    public function store(AccountRequest $request)
    {
        DB::beginTransaction();
        try {
            Account::create($request->validated());
            DB::commit();
            Session::flash('message', 'Account added.');
            return redirect()->route('admin.account.index');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function edit($id)
    {
        $pageTitle = "Update Account";
        $ModuleTitle = "Accounts";
        $data = Account::findOrFail($id);
        return view('Account::account.edit', compact('pageTitle', 'ModuleTitle', 'data'));
    }

    public function update(AccountRequest $request, $id)
    {
        $account = Account::findOrFail($id);
        DB::beginTransaction();
        try {
            $account->update($request->validated());
            DB::commit();
            Session::flash('message', 'Account updated.');
            return redirect()->route('admin.account.index');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    /** Accounts are never deleted (transactions point at them); an unused one can be made inactive. */
    public function destroy($id)
    {
        return $this->setStatus($id, 'inactive', 'Account made inactive. Its past transactions are kept.');
    }

    public function rollback($id)
    {
        return $this->setStatus($id, 'active', 'Account is active again.');
    }

    private function setStatus($id, $status, $message)
    {
        DB::beginTransaction();
        try {
            $account = Account::findOrFail($id);
            $account->status = $status;
            $account->save();
            DB::commit();
            Session::flash('message', $message);
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
        }
        return redirect()->route('admin.account.index');
    }
}

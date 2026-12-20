<?php

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\Account;
use App\Modules\Account\Models\AccountTransfer;
use App\Modules\Account\Requests\TransferRequest;
use DB;
use Session;

class TransferController extends Controller
{
    public function index()
    {
        $pageTitle = "List of Transfers";
        $ModuleTitle = "Transfers between accounts";
        $data = AccountTransfer::with('fromAccount', 'toAccount')->where('status', 'active')
            ->orderBy('transfer_date', 'desc')->orderBy('id', 'desc')->get();
        return view('Account::transfer.index', compact('pageTitle', 'ModuleTitle', 'data'));
    }

    public function inactivelist()
    {
        $pageTitle = "List of Inactive Transfers";
        $ModuleTitle = "Transfers between accounts";
        $Cancel = 'Cancel';
        $data = AccountTransfer::with('fromAccount', 'toAccount')->where('status', 'inactive')
            ->orderBy('transfer_date', 'desc')->orderBy('id', 'desc')->get();
        return view('Account::transfer.index', compact('pageTitle', 'ModuleTitle', 'data', 'Cancel'));
    }

    public function create()
    {
        $pageTitle = "Add Transfer";
        $ModuleTitle = "Transfers between accounts";
        $accounts = Account::options();
        return view('Account::transfer.create', compact('pageTitle', 'ModuleTitle', 'accounts'));
    }

    public function store(TransferRequest $request)
    {
        DB::beginTransaction();
        try {
            $t = AccountTransfer::create($request->validated());
            DB::commit();
            Session::flash('message', 'Transfer saved.');
            return redirect()->route($t->status === 'active' ? 'admin.transfer.index' : 'admin.transfer.inactive');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function edit($id)
    {
        $pageTitle = "Update Transfer";
        $ModuleTitle = "Transfers between accounts";
        $data = AccountTransfer::findOrFail($id);
        $accounts = Account::where(fn ($q) => $q->where('status', 'active')
                ->orWhereIn('id', [$data->from_account_id, $data->to_account_id]))
            ->orderBy('id')->pluck('name', 'id')->all();
        return view('Account::transfer.edit', compact('pageTitle', 'ModuleTitle', 'data', 'accounts'));
    }

    public function update(TransferRequest $request, $id)
    {
        $t = AccountTransfer::findOrFail($id);
        DB::beginTransaction();
        try {
            $t->update($request->validated());
            DB::commit();
            Session::flash('message', 'Transfer updated.');
            return redirect()->route($t->status === 'active' ? 'admin.transfer.index' : 'admin.transfer.inactive');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function destroy($id)
    {
        return $this->setStatus($id, 'active', 'inactive', 'Transfer moved to the inactive list.', 'admin.transfer.inactive');
    }

    public function rollback($id)
    {
        return $this->setStatus($id, 'inactive', 'active', 'Transfer is active again.', 'admin.transfer.index');
    }

    /** Only a transfer already on the inactive list (entered by mistake) can be deleted. */
    public function delete($id)
    {
        DB::beginTransaction();
        try {
            $t = AccountTransfer::findOrFail($id);
            if ($t->status !== 'inactive') {
                DB::rollback();
                Session::flash('danger', 'Only an inactive transfer can be deleted.');
                return redirect()->back();
            }
            $t->delete();
            DB::commit();
            Session::flash('danger', 'Transfer deleted.');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
        }
        return redirect()->route('admin.transfer.inactive');
    }

    private function setStatus($id, $from, $to, $message, $route)
    {
        DB::beginTransaction();
        try {
            $t = AccountTransfer::findOrFail($id);
            if ($t->status !== $from) {
                DB::rollback();
                Session::flash('danger', "Only an {$from} transfer can be changed this way.");
                return redirect()->back();
            }
            $t->status = $to;
            $t->save();
            DB::commit();
            Session::flash('message', $message);
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
        }
        return redirect()->route($route);
    }
}

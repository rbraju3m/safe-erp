<?php

namespace App\Modules\Bank\Controllers;

use App\Modules\Bank\Requests\BankRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Modules\Bank\Requests;
use Illuminate\Support\Facades\Input;


use App\Modules\Bank\Models\Bank;

use DB;
use Session;
use Image;
use File;
use Storage;
use App;
Use Auth;




class BankController extends Controller
{

    public function index()
    {
        $pageTitle = "List of Bank profit / Expense";
        $ModuleTitle = "Bank profit / Expense Information";


        // Get bank  data
        $data = Bank::with('account', 'project')->orderBy('id','desc')
                ->where('status','active')
                ->select('*')
                ->get();

        // return view
        return view("Bank::bank.index", compact('pageTitle','ModuleTitle','data'));
    }


    public function create()
    {
        $pageTitle = "Add Bank profit / Expense Information";
        $ModuleTitle = "Bank profit / Expense Information";

        return view("Bank::bank.create", compact('pageTitle','ModuleTitle'));
    }

    public function store(BankRequest $request)
    {
        $input = $request->all();

        // Add date/time fields
        $now = now();
        $input['expense_date'] = $now->format('d-m-Y');
        $input['expense_day'] = $now->format('l');
        $input['expense_month'] = $now->format('F');
        $input['expense_year'] = $now->format('Y');
        $input['expense_time'] = $now->format('h:i:sa');

        // Handle image upload
        if ($request->hasFile('image_link')) {
            $avatar = $request->file('image_link');
            $image_name = $input['name'] . '-' . time() . '.' . $avatar->getClientOriginalExtension();
            Image::make($avatar)->resize(600, 400)->save(public_path('uploads/bank/' . $image_name));
            $input['image_link'] = $image_name;
        }

        DB::beginTransaction();
        try {
            Bank::create($input); // already saves
            DB::commit();

            Session::flash('message', 'Bank profit/expense added successfully!');

            return $input['status'] === 'active'
                ? redirect()->route('admin.bank.index')
                : redirect()->route('admin.bank.inactive');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function edit($id)
    {
        $pageTitle = "Update Bank Profit / Expense";
        $ModuleTitle = "Bank Profit / Expense Information";

        $data = Bank::findOrFail($id);

        return view("Bank::bank.edit", compact('pageTitle', 'ModuleTitle', 'data'));
    }


    public function update(BankRequest $request, $id)
    {
        // Find bank record or fail
        $bank_model = Bank::findOrFail($id);

        $input = $request->all();

        // Handle image upload
        if ($request->hasFile('image_link')) {
            $file = $request->file('image_link');
            $sizeKb = $file->getSize() / 1024;

            if ($sizeKb > 5120) { // limit 5MB
                return redirect()->back()->with('error', 'This image size is bigger than 5MB');
            }

            $imageName = $input['name'] . '-' . time() . '.' . $file->getClientOriginalExtension();
            Image::make($file)->resize(600, 400)->save(public_path('uploads/bank/' . $imageName));

            // Delete old image if exists
            if ($bank_model->image_link) {
                File::delete(public_path('uploads/bank/' . $bank_model->image_link));
            }

            $input['image_link'] = $imageName;
        } else {
            $input['image_link'] = $bank_model->image_link; // keep old image
        }

        DB::beginTransaction();
        try {
            $bank_model->update($input);
            DB::commit();

            Session::flash('message', 'Bank profit/expense updated successfully!');
            return redirect()->route($input['status'] === 'active' ? 'admin.bank.index' : 'admin.bank.inactive');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back();
        }
    }


    public function destroy($id)
    {
        // Find the bank record
        $bank = Bank::findOrFail($id);

        DB::beginTransaction();
        try {
            $bank->update([
                'status' => 'inactive',
                'updated_by' => Auth::id(),
            ]);

            DB::commit();
            Session::flash('danger', 'Bank profit / Expense moved to Inactive List!');
            return redirect()->route('admin.bank.inactive');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back();
        }
    }


    public function inactivelist()
    {
        $pageTitle = "List of Inactive Bank profit / Expense";
        $ModuleTitle = "Bank profit / Expense Information";
        $Cancel = 'Cancel';

        // Get inactive bank records ordered by updated_at descending
        $data = Bank::with('account', 'project')->where('status', 'inactive')
            ->orderBy('updated_at', 'desc')
            ->get();

        return view("Bank::bank.index", compact('pageTitle', 'ModuleTitle', 'data', 'Cancel'));
    }


    public function rollback($id)
    {
        DB::beginTransaction();
        try {
            // Find the bank record
            $bank = Bank::findOrFail($id);

            // Update status to active
            $bank->status = 'active';
            $bank->updated_by = Auth::user()->id;
            $bank->save();

            DB::commit();

            Session::flash('message', 'Roll Back Successfully!');
            return redirect()->route('admin.bank.index');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back();
        }
    }

    public function delete($id)
    {
        DB::beginTransaction();
        try {
            // Find the bank record or fail
            $bank = Bank::findOrFail($id);

            // Delete the image if exists
            if (!empty($bank->image_link) && File::exists(public_path('uploads/bank/' . $bank->image_link))) {
                File::delete(public_path('uploads/bank/' . $bank->image_link));
            }

            // Delete the bank record
            $bank->delete();

            DB::commit();

            Session::flash('danger', 'Deleted Successfully!');
            return redirect()->route('admin.bank.inactive');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back();
        }
    }


    /** Several bank entries for one account in one form (typing in months of a bank statement). */
    public function bulkCreate(Request $request)
    {
        $pageTitle = 'Add several bank entries';
        $ModuleTitle = 'Bank profit / Expense Information';
        $accountId = old('account_id', $request->query('account_id'));
        return view('Bank::bank.bulk', compact('pageTitle', 'ModuleTitle', 'accountId'));
    }

    public function bulkStore(Request $request)
    {
        $categoryType = [];
        foreach (BankRequest::CATEGORIES as $type => $cats) {
            foreach ($cats as $cat) {
                $categoryType[$cat] = $type;
            }
        }

        // Keep only rows with something typed in; remember their row number for messages.
        $rows = [];
        foreach ((array) $request->input('rows', []) as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $r = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r);
            if (($r['ex_date'] ?? '') === '' && ($r['amount'] ?? '') === '' && ($r['name'] ?? '') === '') {
                continue;
            }
            $r['amount'] = str_replace([',', ' '], '', (string) ($r['amount'] ?? ''));
            $rows[(int) $i + 1] = $r;
        }

        $validator = \Validator::make(
            ['account_id' => $request->input('account_id'), 'rows' => $rows],
            [
                'account_id'        => 'required|integer|exists:accounts,id,status,active',
                'rows'              => 'required|array|min:1',
                'rows.*.ex_date'    => 'required|date|before_or_equal:today',
                'rows.*.category'   => 'required|in:' . implode(',', array_keys($categoryType)),
                'rows.*.amount'     => 'required|numeric|min:0.01|max:9999999999',
                'rows.*.name'       => 'nullable|string|max:255',
                'rows.*.project_id' => 'nullable|required_if:rows.*.category,Investment Return|integer|exists:projects,id',
            ],
            [
                'account_id.required' => 'Choose the account these entries belong to.',
                'account_id.exists'   => 'Choose an active account.',
                'rows.required'       => 'Fill in at least one row.',
                'rows.*.project_id.required_if' => 'Choose the project for :attribute (investment return).',
            ]
        );
        $validator->setAttributeNames(collect($rows)->keys()->flatMap(fn ($n) => [
            "rows.$n.ex_date" => "row $n date", "rows.$n.category" => "row $n category",
            "rows.$n.amount" => "row $n amount", "rows.$n.name" => "row $n description", "rows.$n.project_id" => "row $n project",
        ])->all());

        // The same entry twice (already saved, or twice in this form) is almost always a typing slip.
        $validator->after(function ($v) use ($rows, $request) {
            if ($v->errors()->isNotEmpty() || $request->boolean('allow_duplicates')) {
                return;
            }
            $seen = [];
            foreach ($rows as $n => $r) {
                $key = $r['ex_date'] . '|' . $r['category'] . '|' . round((float) $r['amount'], 2);
                $exists = Bank::where('status', 'active')->where('account_id', $request->input('account_id'))
                    ->where('ex_date', $r['ex_date'])->where('category', $r['category'])
                    ->where('amount', round((float) $r['amount'], 2))->exists();
                if ($exists || isset($seen[$key])) {
                    $v->errors()->add("rows.$n.amount", "Row $n: " . ($exists ? 'this entry is already saved' : "same as row {$seen[$key]}")
                        . '. Tick "allow duplicates" if it really happened twice.');
                }
                $seen[$key] = $seen[$key] ?? $n;
            }
        });

        if ($validator->fails()) {
            return redirect()->route('admin.bank.bulk')->withErrors($validator)->withInput();
        }

        $account = \App\Modules\Account\Models\Account::find($request->input('account_id'));
        $now = now();
        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                Bank::create([
                    'account_id'    => $account->id,
                    'type'          => $categoryType[$r['category']],
                    'category'      => $r['category'],
                    'project_id'    => $r['category'] === 'Investment Return' ? ($r['project_id'] ?? null) : null,
                    'name'          => ($r['name'] ?? '') !== '' ? $r['name'] : $r['category'] . ' (' . $account->name . ')',
                    'amount'        => round((float) $r['amount'], 2),
                    'ex_date'       => $r['ex_date'],
                    'status'        => 'active',
                    'expense_date'  => $now->format('d-m-Y'),
                    'expense_day'   => $now->format('l'),
                    'expense_month' => $now->format('F'),
                    'expense_year'  => $now->format('Y'),
                    'expense_time'  => $now->format('h:i:sa'),
                ]);
            }
            DB::commit();
            Session::flash('message', count($rows) . ' bank entries added to ' . $account->name . '.');
            return redirect()->route('admin.account.reconcile', $account->id);
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->route('admin.bank.bulk')->withInput();
        }
    }
}

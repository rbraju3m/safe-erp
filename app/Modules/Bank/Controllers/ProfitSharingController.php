<?php

namespace App\Modules\Bank\Controllers;

use App\Modules\Bank\Models\ProfitDistribute;
use App\Modules\Bank\Models\ProfitDistributeMember;
use App\Modules\Deposit\Models\Deposit;
use App\Modules\Expense\Models\Expense;
use App\Modules\User\Models\Member;
use App\Modules\User\Models\MemberExit;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Modules\Bank\Requests;


use App\Modules\Bank\Models\Bank;

use DB;
use Session;
use Image;
use File;
use Storage;
use App;
Use Auth;




class ProfitSharingController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function profitSharingIndex()
    {
        $pageTitle = "List of profit sharing";
        $ModuleTitle = "Bank Profit Sharing Information";

        $data = ProfitDistribute::orderBy('id','desc')
                ->select('*')
                ->get();
        return view("Bank::profit-sharing.index", compact('pageTitle','ModuleTitle','data'));
    }

    public function create()
    {
        $pageTitle = "Generate profit Sharing Information";
        $ModuleTitle = "Profit Sharing Information";
        $input = null;

        $activeMember = Member::orderBy('id','desc')
            ->where('status','active')
            ->pluck('name','id')
            ->all();

        return view("Bank::profit-sharing.create", compact('pageTitle','ModuleTitle','activeMember','input'));
    }

    /** Preview of a year's profit sharing. Nothing is saved. */
    public function profitGenerate(Request $request){
        $pageTitle = "Generate profit Sharing Information";
        $ModuleTitle = "Profit Sharing Information";

        $request->validate(['year' => 'required|integer|min:2019|max:' . date('Y')]);
        $year = (int) $request->input('year');
        $skipIds = $this->skipIds($request->input('member_id', []));

        if (ProfitDistribute::where('profit_year', $year)->exists()) {
            return redirect()->back()->with('danger', "Profit sharing for {$year} is already saved.");
        }

        $input = ['year' => $year, 'member_id' => $skipIds];
        $activeMember = Member::orderBy('id','desc')->where('status','active')->pluck('name','id')->all();

        $calc = $this->calculate($year, $skipIds);
        if ($calc['netAmount'] <= 0) {
            return redirect()->back()->with('danger', "No deposits found up to {$year}; nothing to share.");
        }

        return view("Bank::profit-sharing.create", array_merge(
            compact('pageTitle','ModuleTitle','activeMember','input'),
            $calc
        ));
    }

    /**
     * The one place the yearly profit sharing is worked out. Both the preview and the save use
     * it, so what is stored never depends on numbers posted back from the browser.
     *
     * Net profit = bank profit of the year + leaving members' forfeited 50% − bank expense − other expense.
     * Each member's share = net profit × (member's deposits 2019..year − 100 registration)
     *                       ÷ (all active deposits 2019..year − 100 × number of members sharing).
     * (Same formula as before; only moved here from the Blade view.)
     */
    private function calculate($year, array $skipIds)
    {
        $profitMember = Member::orderBy('id','desc')
            ->where('status','active')
            ->whereNotIn('id', $skipIds ?: [0])
            ->pluck('name','id')
            ->all();

        $totalBankProfit = (float) Bank::where('status','active')
            ->where('type','profit')
            ->where('ex_date', 'like', '%' . $year . '%')
            ->sum('amount');
        $totalBankExpense = (float) Bank::where('status','active')
            ->where('type','Expense')
            ->where('ex_date', 'like', '%' . $year . '%')
            ->sum('amount');
        $otherExpense = (float) Expense::where('status','active')
            ->where('ex_date', 'like', '%' . $year . '%')
            ->sum('amount');
        // Forfeited 50% profit of members who left this year: shared with the remaining members.
        $exitDeduction = MemberExit::deductionForYear($year);

        $netProfit = $totalBankProfit + $exitDeduction - ($otherExpense + $totalBankExpense);

        $Deposit = (float) Deposit::where('status', 'active')->whereBetween('year', [2019, $year])->sum('amount');
        $netAmount = $Deposit - count($profitMember) * 100;

        $memberDeposits = Deposit::where('status', 'active')
            ->whereBetween('year', [2019, $year])
            ->whereIn('member_id', array_keys($profitMember) ?: [0])
            ->groupBy('member_id')
            ->select('member_id', DB::raw('SUM(amount) as total'))
            ->pluck('total', 'member_id');

        $members = [];
        $totalPersonProfit = 0;
        foreach ($profitMember as $id => $name) {
            $deposit = (float) ($memberDeposits[$id] ?? 0) - 100;
            $profit = $netAmount > 0 ? $netProfit * $deposit / $netAmount : 0;
            $members[$id] = ['name' => $name, 'deposit' => $deposit, 'profit' => $profit];
            $totalPersonProfit += $profit;
        }

        return compact('profitMember','totalBankProfit','totalBankExpense','otherExpense',
            'exitDeduction','netProfit','netAmount','members','totalPersonProfit');
    }

    private function skipIds($ids)
    {
        return array_values(array_filter(array_map('intval', (array) $ids)));
    }



    public function getYearWiseProfitExpense(){
        $year = (int) request('year');
        $response = [];
        $response['totalBankProfit'] = Bank::orderBy('id','desc')
                                        ->where('status','active')
                                        ->where('type','profit')
                                        ->where('expense_year',$year)
                                        ->select('*')
                                        ->sum('amount');
        $response['totalBankExpense'] = Bank::orderBy('id','desc')
                                ->where('status','active')
                                ->where('type','Expense')
                                ->where('expense_year',$year)
                                ->select('*')
                                ->sum('amount');

        $response['otherExpense'] = Expense::orderBy('id','desc')
                                    ->where('status','active')
                                    ->where('expense_year',$year)
                                    ->select('*')
                                    ->sum('amount');
        $response['exitDeduction'] = MemberExit::deductionForYear($year);
        return $response;
    }

    /**
     * Save a year's profit sharing. Only the year and the skipped members come from the form;
     * every amount is recalculated here. A year can be saved once.
     */
    public function profitGenerateStore(Request $request)
    {
        $request->validate(['profit_year' => 'required|integer|min:2019|max:' . date('Y')]);
        $year = (int) $request->input('profit_year');
        $skipIds = $this->skipIds($request->input('skip_member_id', []));

        DB::beginTransaction();
        try {
            // Locks the year's rows (or the gap where they would go) so two saves can't race.
            if (ProfitDistribute::where('profit_year', $year)->lockForUpdate()->exists()) {
                DB::rollback();
                Session::flash('danger', "Profit sharing for {$year} is already saved. Nothing was changed.");
                return redirect()->route('admin_profit_sharing_index');
            }

            $calc = $this->calculate($year, $skipIds);
            if ($calc['netAmount'] <= 0 || !$calc['members']) {
                DB::rollback();
                Session::flash('danger', "Nothing to share for {$year}.");
                return redirect()->route('admin_profit_sharing');
            }

            $profitDistribute = ProfitDistribute::create([
                'profit_year'         => $year,
                'net_amount'          => $calc['netAmount'],
                // stored bank_profit includes the leaving members' share so net_profit = bank_profit - expenses holds
                'bank_profit'         => $calc['totalBankProfit'] + $calc['exitDeduction'],
                'bank_expense'        => $calc['totalBankExpense'],
                'other_expense'       => $calc['otherExpense'],
                'net_profit'          => $calc['netProfit'],
                'total_profit_member' => count($calc['members']),
            ]);

            foreach ($calc['members'] as $memberId => $row) {
                ProfitDistributeMember::create([
                    'profit_id'      => $profitDistribute->id,
                    'member_id'      => $memberId,
                    'deposit_amount' => $row['deposit'],
                    'profit_amount'  => round($row['profit'], 2),
                ]);
            }

            DB::commit();
            Session::flash('message', "Profit sharing for {$year} saved.");
            return redirect()->route('admin_profit_sharing_index');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->route('admin_profit_sharing');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $pageTitle = "Update Bank profit / Expense";
        $ModuleTitle = "Bank profit / Expense Information";

        // Find Expense
        $data = Bank::where('id', $id)
                        ->select('*')
                        ->first();

        return view("Bank::bank.edit", compact('pageTitle','ModuleTitle','data'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Requests\BankRequest $request, $id)
    {
        // Find expense
        $bank_model = Bank::where('id', $id)
            ->select('*')
            ->first();

        $input = $request->all();

        if (isset($input['image_link']) && !empty($input['image_link'])) {
            $expense_img = $request->file('image_link');
            $image_info = getimagesize($expense_img);
            $size = $request->file('image_link')->getSize()/1024;

            if($size < 5120){
                // echo "5mb er soman ba soto";
                $avatar = $request->file('image_link');
                $expense_img_title = $input['name'].'-'.time().'.'.$avatar->getClientOriginalExtension();
                Image::make($avatar)->resize(600, 400)->save( public_path('/uploads/bank/' . $expense_img_title) );
                $input['image_link'] = $expense_img_title;
                // File::Delete($member_model->image_link);
                File::delete(public_path().'/uploads/bank/'.$bank_model->image_link);
            }else{
                Session::flash('error', 'This Image size bigger than 5MB');
                return redirect()->back();
            }
        }else{
            $input['image_link'] = $bank_model['image_link'];
            // echo $input['image_link'];
        }

        DB::beginTransaction();
        try {

            $result = $bank_model->update($input);
            $bank_model->save();

            DB::commit();

            Session::flash('message', 'Successfully updated!');
            $status = $input['status'];
            if ($status =='active') {
                return redirect('admin-bank-index');
            }else{
                return redirect('admin-bank-inactive');
            }
        }
        catch (\Exception $e) {
            //If there are any exceptions, rollback the transaction`
            DB::rollback();
            Session::flash('danger', $e->getMessage());
        }

        // return redirect()->back()->withInput();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        /* Transaction Start Here */
            DB::beginTransaction();
            try {

                $data = DB::table('bankprofitexpense')->where('id',$id);
                $data->update([
                        'status' => 'inactive',
                        'updated_by' => Auth::user()->id,
                    ]);
                DB::commit();
                Session::flash('danger', 'Bank profit / Expense Added Inactive List !');
                return redirect('admin-bank-inactive');
            } catch (\Exception $e) {
                //If there are any exceptions, rollback the transaction`
                DB::rollback();
                print($e->getMessage());
                exit();
                Session::flash('danger', $e->getMessage());
            }
    }

    public function inactivelist(){
        $pageTitle = "List of Inactive Bank profit / Expense";
        $ModuleTitle = "Bank profit / Expense Information";

        $Cancel = 'Cancel';


        // Get inactive Expense data
        $data = Bank::where('status','inactive')
                ->select('*')
                ->orderby('updated_at','desc')
                ->get();

        // return view
        return view("Bank::bank.index", compact('pageTitle','ModuleTitle','data','Cancel'));
    }

    public function rollback($id){
        /* Transaction Start Here */
            DB::beginTransaction();
            try {

                $data = DB::table('bankprofitexpense')->where('id',$id);
                $data->update([
                        'status' => 'active',
                        'updated_by' => Auth::user()->id,
                    ]);
                DB::commit();
                Session::flash('message', 'Roll Back Successfully !');
                return redirect('admin-bank-index');

            } catch (\Exception $e) {
                //If there are any exceptions, rollback the transaction`
                DB::rollback();
                print($e->getMessage());
                exit();
                Session::flash('danger', $e->getMessage());
            }
    }


    public function delete($id){
        /* Transaction Start Here */
            DB::beginTransaction();
            try {
                $bank_model = Bank::where('id', $id)
                                ->select('*')
                                ->first();

                $bank_data = DB::table('bankprofitexpense')->where('id',$id);
                File::delete(public_path().'/uploads/bank/'.$bank_model->image_link);

                $bank_data->delete();

                DB::commit();
                Session::flash('danger', 'Delete Successfully !');
                return redirect('admin-bank-inactive');

            } catch (\Exception $e) {
                //If there are any exceptions, rollback the transaction`
                DB::rollback();
                print($e->getMessage());
                exit();
                Session::flash('danger', $e->getMessage());
            }
    }

    public function profitSharingDetails(){
        $profitID = $_GET['profit_id'];
        $memberProfitDetails = ProfitDistributeMember::where('profit_id',$profitID)->get();
        $view = \Illuminate\Support\Facades\View::make('Bank::profit-sharing._profit_details',compact('memberProfitDetails'));

        $contents = $view->render();
        $response['result'] = 'success';
        $response['content'] = $contents;

        $response['header'] = 'Profit sharing details ';
//        $response['headerSmall'] = 'I AM ';


        return $response;    }
}

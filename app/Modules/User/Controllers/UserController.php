<?php

namespace App\Modules\User\Controllers;

use App\Modules\Bank\Models\ProfitDistributeMember;
use App\Modules\Deposit\Models\Deposit;
use App\Http\Controllers\Controller;
use App\Modules\User\Requests;

use App\Modules\User\Models\Member;
use App\Modules\User\Models\User;
use App\Modules\User\Models\MemberExit;
use Illuminate\Support\Facades\Cache;


use DB;
use Illuminate\Http\Request;
use Session;
use Image;
use File;
use Storage;
use App;
Use Auth;

class UserController extends Controller
{
    /**
     * @return bool
     */
    protected function isGetRequest(){
        return Input::server("REQUEST_METHOD") == "GET";
    }


    /**
     * @return bool
     */
    protected function isPostRequest(){
        return Input::server("REQUEST_METHOD") == "POST";
    }

    /** Admin may edit any member; anyone else only the member record linked to their login. */
    private function canEditMember($id)
    {
        $user = Auth::user();
        return $user->type === 'Admin' || (int) $user->user_id === (int) $id;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $pageTitle   = "List of Member Information";
        $ModuleTitle = "Member Information";

        // Fetch active members (latest first)
        $data = Member::where('status', 'active')
            ->orderByDesc('id')
            ->get();

        // Return to blade
        return view('User::user.index', compact('pageTitle', 'ModuleTitle', 'data'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $pageTitle = "Add Member Information";
        $ModuleTitle = "Member Information";

        return view("User::user.create", compact('pageTitle','ModuleTitle'));
    }

    public function store(Requests\UserRequest $request)
    {
        $input = $request->all();
        $name = preg_replace('/\s+/', '', $input['name']);

        // Join information
        $input['join_date']  = date("d-m-Y");
        $input['join_day']   = date("l");
        $input['join_month'] = date("F");
        $input['join_year']  = date("Y");
        $input['join_time']  = date("h:i:sa");

        // Check duplicate mobile
        if (Member::where('mobile', $input['mobile'])->exists()) {
            Session::flash('info', 'This Mobile Already Exists!');
            return redirect()->back()->withInput();
        }

        // Handle image
        $member_img_title = null;
        if ($request->hasFile('image_link')) {
            $avatar = $request->file('image_link');
            $sizeKb = $avatar->getSize() / 1024;

            if ($sizeKb > 5120) {
                Session::flash('error', 'This Image size is bigger than 5MB');
                return redirect()->back()->withInput();
            }

            $member_img_title = $name . '-' . time() . '.' . $avatar->getClientOriginalExtension();
            Image::make($avatar)
                ->resize(600, 400)
                ->save(public_path('/uploads/member/' . $member_img_title));

            $input['image_link'] = $member_img_title;
        }

        DB::beginTransaction();

        try {
            $member_data = Member::create($input);

            $user = new User();
            $user->user_id     = $member_data->id;
            $user->name        = $input['name'];
            $user->email       = $input['mobile'];
            $user->type        = $input['type'];
            $user->image_link  = $member_img_title;
            $user->password    = bcrypt($input['mobile']); // Laravel helper
            $user->save();

            DB::commit();

            Session::flash('message', 'Member added successfully!');
            return $input['status'] === 'active'
                ? redirect()->route('admin.member.index')
                : redirect()->route('admin.member.inactive');

        } catch (\Exception $e) {
            DB::rollBack();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $pageTitle = "Update Member Information";
        $ModuleTitle = "Member Information";

        if (!$this->canEditMember($id)) {
            Session::flash('danger', 'You can only edit your own profile.');
            return redirect()->route('admin.member.index');
        }

        // Find member
        $data = Member::find($id);

        if (!$data) {
            Session::flash('error', 'Member not found!');
            return redirect()->route('admin.member.index');
        }

        return view("User::user.edit", compact('pageTitle','ModuleTitle','data'));
    }


    public function update(Requests\UserUpdateRequest $request, $id)
    {
        if (!$this->canEditMember($id)) {
            Session::flash('danger', 'You can only edit your own profile.');
            return redirect()->route('admin.member.index');
        }

        $member = Member::findOrFail($id);
        $user = User::where('user_id', $id)->firstOrFail();

        $input = $request->all();

        // A member who left stays 'left'; settle-and-leave is the only way in or out of that state.
        if ($member->status === 'left') {
            $input['status'] = 'left';
        }

        // Only an Admin may change role, status or member number. A member editing their own
        // profile keeps the stored values whatever the form posts.
        if (Auth::user()->type !== 'Admin') {
            $input['type'] = $user->type;
            foreach (['status', 'member_id'] as $locked) {
                $input[$locked] = $member->getAttribute($locked);
            }
        }
        $nameSlug = preg_replace('/\s+/', '', $input['name']);

        // Check if mobile exists for another member
        $mobileExists = Member::where('mobile', $input['mobile'])
            ->where('id', '!=', $id)
            ->exists();

        if ($mobileExists) {
            Session::flash('info', 'This Mobile Already Exists!');
            return redirect()->back()->withInput();
        }

        // Handle image upload
        if ($request->hasFile('image_link')) {
            $image = $request->file('image_link');
            $sizeKb = $image->getSize() / 1024;

            if ($sizeKb > 5120) {
                Session::flash('error', 'This Image size is bigger than 5MB');
                return redirect()->back();
            }

            $imageName = $nameSlug . '-' . time() . '.' . $image->getClientOriginalExtension();
            Image::make($image)->resize(600, 400)->save(public_path('/uploads/member/' . $imageName));

            // Delete old image
            if ($member->image_link) {
                File::delete(public_path('/uploads/member/' . $member->image_link));
            }

            $input['image_link'] = $imageName;
        } else {
            $input['image_link'] = $member->image_link;
        }

        // Preserve join details
        $input['join_date'] = $member->join_date;
        $input['join_day'] = $member->join_day;
        $input['join_month'] = $member->join_month;
        $input['join_year'] = $member->join_year;
        $input['join_time'] = $member->join_time;

        $userData = [
            'name' => $input['name'],
            'email' => $input['mobile'],
            'type' => $input['type'],
            'image_link' => $input['image_link']
        ];

        DB::beginTransaction();
        try {
            $member->update($input);
            $user->update($userData);

            DB::commit();

            Session::flash('message', 'Successfully updated!');
            if ($input['status'] === 'left') {
                return redirect()->route('admin.member.exits');
            }
            return $input['status'] === 'active'
                ? redirect()->route('admin.member.index')
                : redirect()->route('admin.member.inactive');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $member = Member::findOrFail($id);
            if ($member->status !== 'active') {
                DB::rollback();
                Session::flash('danger', 'Only an active member can be made inactive.');
                return redirect()->back();
            }
            $member->status = 'inactive';
            $member->save();

            DB::commit();

            Session::flash('message', 'Member added to Inactive List!');
            return redirect()->route('admin.member.inactive');
        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->back();
        }
    }


    public function inactivelist()
    {
        $pageTitle = "List of Inactive Members";
        $ModuleTitle = "Member Information";

        $Cancel = 'Cancel';

        // Fetch all inactive members, latest updated first
        $data = Member::where('status', 'inactive')
            ->orderBy('updated_at', 'desc')
            ->get();

        return view("User::user.index", compact('pageTitle', 'ModuleTitle', 'data', 'Cancel'));
    }

    public function rollback($id)
    {
        DB::beginTransaction();
        try {
            $member = Member::findOrFail($id);
            if ($member->status !== 'inactive') {
                DB::rollback();
                Session::flash('danger', 'Only an inactive member can be rolled back.');
                return redirect()->back();
            }
            $member->status = 'active';
            $member->save();

            DB::commit();

            Session::flash('message', 'Member rolled back successfully!');
            return redirect()->route('admin.member.index'); // Using route helper

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->back();
        }
    }


    /**
     * What a leaving member is owed: deposits (without registration fee) + profit − 50% of profit.
     * Used by the delete confirmation screen and by permanentDelete(), so both always agree.
     */
    private function memberSettlement($id)
    {
        $depositArray = [];
        $totalDeposit = 0;
        $profitArray = [];
        $totalProfit = 0;

        // Cover every year the member has deposits for (including any paid in advance), so the
        // refund equals exactly the deposits that get marked 'refunded'.
        $lastYear = max((int) date('Y'), (int) Deposit::where('member_id', $id)->max('year'));
        for ($year = 2019; $year <= $lastYear; $year++) {
            $deposit = Deposit::where('member_id', $id)
                ->where('status', 'active')
                ->where('type', '!=', 'Registration')
                ->where('year', $year)
                ->sum('amount');

            $depositArray[$year] = $deposit;
            $totalDeposit += $deposit ?: 0;

            $profit = ProfitDistributeMember::join('profit_distribute', 'profit_distribute.id', '=', 'profit_distribute_member.profit_id')
                ->where('profit_distribute_member.member_id', $id)
                ->where('profit_distribute.profit_year', $year)
                ->select('profit_distribute_member.profit_amount')
                ->first();

            $profitAmount = $profit ? $profit->profit_amount : 0;
            $profitArray[$year] = $profitAmount;
            $totalProfit += $profitAmount;
        }

        // Paid half rounds up (matches the Grand Total shown before), deduction takes the remainder,
        // so paid + deduction always equals the total profit exactly.
        $profitPaid = round($totalProfit / 2, 2);
        $deduction = round($totalProfit - $profitPaid, 2);

        $registrationFee = Deposit::where('member_id', $id)
            ->where('status', 'active')
            ->where('type', 'Registration')
            ->sum('amount');

        return [
            'depositArray'    => $depositArray,
            'totalDeposit'    => $totalDeposit,
            'profitArray'     => $profitArray,
            'totalProfit'     => $totalProfit,
            'deduction'       => $deduction,
            'profitPaid'      => $profitPaid,
            'registrationFee' => $registrationFee,
            'grandTotal'      => $totalDeposit + $profitPaid,
        ];
    }

    /** Confirm page for removing a member: shows the settlement. Read-only. */
    public function delete($id)
    {
        $member = Member::findOrFail($id);
        if ($member->status === 'left') {
            Session::flash('danger', 'This member has already left.');
            return redirect()->route('admin.member.exits');
        }

        extract($this->memberSettlement($id));
        $hasHistory = $this->memberHasHistory($id);

        $pageTitle = $hasHistory ? "Confirm Settlement" : "Confirm Deletion";
        $ModuleTitle = "Member Information";

        return view("User::user.deleteconfirm", compact(
            'pageTitle', 'ModuleTitle', 'depositArray', 'totalDeposit', 'profitArray',
            'totalProfit', 'deduction', 'grandTotal', 'registrationFee', 'member', 'hasHistory'
        ));
    }

    /** True if the member has any deposit or profit-sharing row, i.e. something that must be kept. */
    private function memberHasHistory($id)
    {
        return Deposit::where('member_id', $id)->exists()
            || ProfitDistributeMember::where('member_id', $id)->exists();
    }

    /**
     * Remove a member.
     * - With deposits or profit history: settle. A member_exits row records what is paid out; their
     *   deposits (except the registration fee, which the society keeps) are marked 'refunded'; the
     *   member is marked 'left' and their login removed. Deposit and profit history stay, so past
     *   years' totals never change when someone leaves.
     * - With no history at all (e.g. added by mistake): deleted outright.
     */
    public function permanentDelete($id)
    {
        DB::beginTransaction();

        try {
            $member = Member::lockForUpdate()->findOrFail($id);
            if ($member->status === 'left') {
                DB::rollback();
                Session::flash('danger', 'This member has already left.');
                return redirect()->route('admin.member.exits');
            }

            if (!$this->memberHasHistory($id)) {
                $member->delete();
                User::where('user_id', $id)->delete();
                DB::commit();

                if ($member->image_link && File::exists(public_path('uploads/member/' . $member->image_link))) {
                    File::delete(public_path('uploads/member/' . $member->image_link));
                }
                Session::flash('message', 'Member deleted (they had no deposits or profit history).');
                return redirect()->route('admin.member.inactive');
            }

            $accountId = (int) request('account_id');
            if (!\App\Modules\Account\Models\Account::where('status', 'active')->whereKey($accountId)->exists()) {
                DB::rollback();
                Session::flash('danger', 'Choose the account the payout is paid from.');
                return redirect()->route('admin.member.delete', $id);
            }

            $s = $this->memberSettlement($id);

            // The dashboard subtracts profit_paid; the refunded deposits drop out of the active
            // totals; profit sharing gives deduction_amount to the remaining members this year.
            MemberExit::create([
                'account_id'        => $accountId,
                'member_id'         => $member->id,
                'member_name'       => $member->name,
                'mobile'            => $member->mobile,
                'total_deposit'     => $s['totalDeposit'],
                'total_profit'      => $s['totalProfit'],
                'deduction_amount'  => $s['deduction'],
                'profit_paid'       => $s['profitPaid'],
                'registration_fee'  => $s['registrationFee'],
                'deposits_retained' => true,
                'paid_amount'       => $s['grandTotal'],
                'exit_date'         => date('Y-m-d'),
                'status'            => 'active',
            ]);

            Deposit::where('member_id', $id)
                ->where('status', 'active')
                ->where('type', '!=', 'Registration')
                ->update(['status' => 'refunded', 'updated_by' => Auth::id(), 'updated_at' => now()]);

            $member->status = 'left';
            $member->save();
            User::where('user_id', $id)->delete();

            DB::commit();
            Cache::forget('dashboard_totals');

            Session::flash('message', 'Settled. ' . $member->name . ' is now in Left Members; pay out '
                . number_format($s['grandTotal'], 2) . '.');
            return redirect()->route('admin.member.exits');

        } catch (\Exception $e) {
            DB::rollback();
            Session::flash('danger', 'Error: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function exits()
    {
        $pageTitle = "Left Members";
        $ModuleTitle = "Member Information";

        $data = MemberExit::orderBy('exit_date', 'desc')->orderBy('id', 'desc')->get();

        return view("User::user.exits", compact('pageTitle', 'ModuleTitle', 'data'));
    }

        /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */


    public function show($id)
    {
        $member = Member::where('member.id', $id)->first();

        if (!$member) {
            return [
                'result' => 'error',
                'content' => '',
                'header' => 'Member not found'
            ];
        }

        // Last 10 Deposits
        $deposite = Deposit::where('member_id', $id)
            ->where('status', 'active')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Calculate yearly totals (from 2019 to current year)
        $startYear = 2019;
        $currentYear = date('Y');
        $yearTotals = [];

        for ($year = $startYear; $year <= $currentYear; $year++) {
            $yearTotals[$year] = Deposit::where('member_id', $id)
                ->where('status', 'active')
                ->where('year', $year)
                ->sum('amount');
        }

        // Total sum of all deposits
        $grandTotal = array_sum($yearTotals);

        $view = \Illuminate\Support\Facades\View::make('User::user.show', compact(
            'member', 'deposite', 'yearTotals', 'grandTotal', 'startYear', 'currentYear'
        ));

        $contents = $view->render();

        return [
            'result' => 'success',
            'content' => $contents,
            'header' => $member->name . ' Profile',
        ];
    }



    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function showDeposit(){
        $response = [];
        $member_id = $_GET['member_id'];

        $member = Member::where('member.id', $member_id)->first();

        if ($member) {
            $years = range(2019, 2027);
            $deposits = [];

            foreach ($years as $year) {
                $deposits[$year] = Deposit::where('member_id', $member_id)
                    ->where('status', 'active')
                    ->where('year', $year)
                    ->get();
            }

            // get profits
            $profits = [];
            foreach ($years as $year) {
                $profit = DB::table('profit_distribute')
                    ->join('profit_distribute_member','profit_distribute_member.profit_id','=','profit_distribute.id')
                    ->where('profit_distribute.profit_year', $year)
                    ->where('profit_distribute_member.member_id', $member->id)
                    ->first();

                $profits[$year] = $profit ? $profit->profit_amount : 0;
            }

            $view = \Illuminate\Support\Facades\View::make('User::user.showMemberDeposite', compact('member', 'deposits', 'years', 'profits'));
            $response['result'] = 'success';
            $response['content'] = $view->render();
            $response['header'] = $member->name . ' Total Deposit View';
        } else {
            $response['result'] = 'error';
            $response['message'] = 'Member not found.';
        }

        return $response;
    }


    public function depositDetails($id)
    {
        $member = Member::where('id', $id)
            ->where('status', 'active')
            ->select('id', 'name', 'mobile', 'image_link')
            ->first();

        if (!$member) {
            abort(404, 'Member not found');
        }

        $pageTitle = $member->name . " Deposit List";

        // Fetch all deposits (2019–2027)
        $startYear = 2019;
        $endYear   = 2027;

        $data = Deposit::join('member', 'member.id', '=', 'deposite.member_id')
            ->where('deposite.member_id', $id)
            ->whereBetween('deposite.year', [$startYear, $endYear])
            ->where('member.status', 'active')
            ->where('deposite.status', 'active')
            ->select('member.name', 'member.mobile', 'member.image_link', 'deposite.*')
            ->orderBy('deposite.year', 'desc')
            ->orderBy('deposite.month', 'desc')
            ->get();

        // Calculate total
        $Total_amount = $data->sum('amount');

        $ModuleTitle = $member->name . " Total Deposit: " . number_format($Total_amount, 2) . " TK";

        $memberList = Member::where('status', 'active')
            ->orderBy('id', 'asc')
            ->pluck('name', 'id')
            ->all();

        array_push($memberList, "Select Member");
        krsort($memberList);

        return view("User::user.memberDepositDetails", compact(
            'pageTitle',
            'ModuleTitle',
            'data',
            'memberList'
        ));
    }

    public function ChangeForm(){
        $pageTitle = Auth::user()->name." Information";
        $ModuleTitle = "Change Password";

        return view("User::password.create", compact('pageTitle','ModuleTitle'));
    }

    public function change(Requests\PasswordUpdate $request){
        $input = $request->all();
        $password = password_hash($input['password'], PASSWORD_BCRYPT);

        $login_id = Auth::user()->id;

        $user_model = User::where('id', $login_id)
            ->select('*')
            ->first();

        /* Transaction Start Here */
            DB::beginTransaction();
            try {

                $user_model->update([
                        'password' => $password,
                    ]);
                DB::commit();
                Session::flash('message', 'Password Change Successfully ! New Password '.$input['password']);
                return redirect()->route('admin.member.password.change.form');

            } catch (\Exception $e) {
                //If there are any exceptions, rollback the transaction`
                DB::rollback();
                print($e->getMessage());
                exit();
                Session::flash('danger', $e->getMessage());
            }
    }

    public function specificData(Request $request)
    {
        $response = [];

        $memberId = $request->get('member_id');

        // Use firstOrFail for automatic 404 if not found
        $member = Member::where('id', $memberId)
            ->where('status', 'active')
            ->first();

        if (!$member) {
            return response()->json([
                'result' => 'error',
                'message' => 'Member not found or inactive.',
            ]);
        }

        // Define years dynamically (2019–2027)
        $years = range(2019, 2027);

        // Query all deposits in one go
        $deposits = Deposit::where('member_id', $memberId)
            ->where('status', 'active')
            ->whereIn('year', $years)
            ->select('year', DB::raw('SUM(amount) as total'))
            ->groupBy('year')
            ->pluck('total', 'year');

        // Calculate totals for each year
        $yearlyTotals = [];
        $total = 0;

        foreach ($years as $year) {
            $yearlyTotals[$year] = $deposits[$year] ?? 0;
            $total += $yearlyTotals[$year];
        }

        // Expected deposit per year (can move to config later)
        $expected = [
            2019 => 30100,
            2020 => 30000,
            2021 => 30000,
            2022 => 30000,
            2023 => 35000,
            2024 => 35000,
            2025 => 35000,
            2026 => 35000,
            2027 => 35000,
        ];

        $totalExpected = array_sum($expected);
        $totalDue = $totalExpected - $total;

        $view = view('User::user.showSpecificMember', compact(
            'member',
            'years',
            'yearlyTotals',
            'expected',
            'total',
            'totalDue'
        ));

        $response = [
            'result' => 'success',
            'content' => $view->render(),
            'header' => 'Hi ' . Auth::user()->name,
            'headerSmall' => 'I AM ' . $member->name,
        ];

        return $response;
    }

}

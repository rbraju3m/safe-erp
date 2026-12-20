<?php

namespace App\Http\Controllers;

use App\Modules\Expense\Models\Investment;
use Illuminate\Http\Request;
use App\Modules\User\Models\Member;
use App\Modules\User\Models\MemberExit;
use App\Modules\Deposit\Models\Deposit;
use App\Modules\Expense\Models\Expense;
use App\Modules\Bank\Models\Bank;
use Illuminate\Support\Facades\Cache;


class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    /*public function index()
    {
        $allMember = Member::orderBy('id','desc')
                    ->where('status','active')
                    ->select('*')
                    ->get();

        $totalMember = Member::orderBy('id','desc')
                    ->where('status','active')
                    ->count();

        $totalDeposit = Deposit::where('status', 'active')
                        ->select('amount')
                        ->sum('amount');

        $totalExpense = Expense::orderBy('id','desc')
            ->where('status','active')
            ->select('amount')
            ->sum('amount');

        $totalBankProfit = Bank::orderBy('id','desc')
            ->where('status','active')
            ->where('type','profit')
            ->select('amount')
            ->sum('amount');


        $totalBankExpense = Bank::orderBy('id','desc')
                ->where('status','active')
                ->where('type','expense')
                ->select('amount')
                ->sum('amount');


        $totalInvestment = Investment::orderBy('id','desc')
                ->where('status','active')
                ->select('amount')
                ->sum('amount');

        return view("backend.admin.index", compact(
            'allMember',
            'totalMember',
            'totalDeposit',
            'totalExpense',
            'totalBankProfit',
            'totalInvestment',
            'totalBankExpense'
            )
        );
    }*/

    public function index()
    {
        // A value cached by an older version of this method would be wrong; drop it once.
        if (($cached = Cache::get('dashboard_totals')) && ($cached['version'] ?? 0) < 2) {
            Cache::forget('dashboard_totals');
        }

        $totals = Cache::remember('dashboard_totals', 300, function () {
            return [
                'version'         => 2,
                'totalMember'     => Member::where('status', 'active')->count(),
                'totalDeposit'    => Deposit::where('status', 'active')->sum('amount'),
                'totalExpense'    => Expense::where('status', 'active')->sum('amount'),
                'totalInvestment' => Investment::where('status', 'active')->sum('amount'),
                'totalBankProfit' => Bank::where(['status' => 'active', 'type' => 'profit'])->sum('amount'),
                'totalBankExpense'=> Bank::where(['status' => 'active', 'type' => 'expense'])->sum('amount'),
                // Members who left: the profit actually paid out leaves the pool. Their deposit refund
                // needs no term: refunded deposits are no longer 'active'. Older exits deleted the deposits
                // including the registration fee the society kept, so that fee is added back for them only.
                'totalExitProfitPaid'      => MemberExit::where('status', 'active')->sum('profit_paid'),
                'totalExitRegistrationFee' => MemberExit::where('status', 'active')->where('deposits_retained', false)->sum('registration_fee'),
            ];
        });

        $allMember = Member::where('status', 'active')->latest()->get();

        return view('backend.admin.index', array_merge($totals, compact('allMember')));
    }
}

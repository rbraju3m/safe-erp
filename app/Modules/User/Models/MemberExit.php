<?php

namespace App\Modules\User\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;

class MemberExit extends Model {
    use \App\Support\ClearsDashboardCache;


    protected $table = 'member_exits';
    protected $fillable = [
        'account_id',
        'member_id',
        'member_name',
        'mobile',
        'total_deposit',
        'total_profit',
        'deduction_amount',
        'profit_paid',
        'registration_fee',
        'deposits_retained',
        'paid_amount',
        'exit_date',
        'note',
        'status',
        'created_by',
        'updated_by',
    ];

    // boot() function used to insert logged user_id at 'created_by' & 'updated_by'
    public function account() {
        return $this->belongsTo(\App\Modules\Account\Models\Account::class, 'account_id');
    }

    public static function boot(){
        parent::boot();
        static::creating(function($query){
            if(Auth::check()){
                $query->created_by = Auth::user()->id;
            }
        });
        static::updating(function($query){
            if(Auth::check()){
                $query->updated_by = Auth::user()->id;
            }
        });
    }

    /**
     * Forfeited profit of members who left in $year — shared among the remaining members
     * in that year's profit sharing.
     */
    public static function deductionForYear($year)
    {
        return (float) static::where('status', 'active')
            ->whereYear('exit_date', $year)
            ->sum('deduction_amount');
    }
}

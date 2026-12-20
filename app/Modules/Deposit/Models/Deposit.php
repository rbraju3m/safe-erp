<?php

namespace App\Modules\Deposit\Models;

use Illuminate\Database\Eloquent\Model;

use App;
use Auth;

class Deposit extends Model {
    use \App\Support\ClearsDashboardCache;


    protected $table = 'deposite';
    protected $fillable = [
        'account_id',
        'member_id',
        'month',
        'year',
        'type',
        'note',
        'amount',
        'payment_day',
        'payment_month',
        'payment_year',
        'payment_time',
        'payment_date',
        'status',
        'updated_by',
        'created_by',
    ];



    // TODO :: boot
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

}

<?php

namespace App\Modules\Account\Models;

use Auth;
use Illuminate\Database\Eloquent\Model;

/** A balance read off a statement (or a cash count) for one account on one date. */
class AccountReconciliation extends Model {

    protected $table = 'account_reconciliations';
    protected $fillable = ['account_id', 'statement_date', 'statement_balance', 'note', 'created_by', 'updated_by'];

    protected $casts = [
        'statement_balance' => 'float',
        'statement_date'    => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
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

<?php

namespace App\Modules\Account\Models;

use Auth;
use Illuminate\Database\Eloquent\Model;

/**
 * A place money is kept: a bank account, cash in hand, or a fixed deposit (FDR).
 * opening_balance is the balance at the end of opening_date, typed in from a statement; the
 * account's balance is opening_balance plus every transaction dated after opening_date.
 */
class Account extends Model {
    use \App\Support\ClearsDashboardCache;

    public const TYPES = ['Bank', 'Cash', 'FDR'];

    protected $table = 'accounts';
    protected $fillable = [
        'name', 'type', 'bank_name', 'account_no', 'opening_balance', 'opening_date', 'note',
        'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'opening_balance' => 'float',
        'opening_date'    => 'date',
    ];

    /** Active accounts for a select box: [id => name]. */
    public static function options()
    {
        return static::where('status', 'active')->orderBy('id')->pluck('name', 'id')->all();
    }

    /** Options for editing a record: active accounts plus the record's own account even if inactive. */
    public static function optionsIncluding($accountId)
    {
        return static::where(fn ($q) => $q->where('status', 'active')->orWhere('id', $accountId))
            ->orderBy('id')->pluck('name', 'id')->all();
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

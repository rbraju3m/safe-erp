<?php

namespace App\Modules\Account\Models;

use Auth;
use Illuminate\Database\Eloquent\Model;

/** Money moved from one account to another (bank to cash, bank to FDR, FDR matured back, ...). */
class AccountTransfer extends Model {
    use \App\Support\ClearsDashboardCache;

    protected $table = 'account_transfers';
    protected $fillable = [
        'from_account_id', 'to_account_id', 'amount', 'transfer_date', 'note', 'status',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'amount'        => 'float',
        'transfer_date' => 'date',
    ];

    public function fromAccount() {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    public function toAccount() {
        return $this->belongsTo(Account::class, 'to_account_id');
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

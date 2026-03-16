<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'reference_number', 'bank_account_id', 'related_account_id',
        'type', 'amount', 'balance_before', 'balance_after', 'status', 'note'
    ];

    public function bankAccount() {
        return $this->belongsTo(BankAccount::class);
    }

    public static function generateReference(): string
    {
        return 'TRX-' . strtoupper(bin2hex(random_bytes(8)));
    }
    public function relatedAccount()
    {
        return $this->belongsTo(BankAccount::class, 'related_account_id');
    }
}
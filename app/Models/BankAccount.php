<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = ['user_id', 'account_number', 'balance', 'status'];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function transactions() {
        return $this->hasMany(Transaction::class);
    }

    // Auto-generate nomor rekening saat register
    public static function generateAccountNumber(): string
    {
        do {
            $number = '8' . str_pad(rand(0, 999999999), 9, '0', STR_PAD_LEFT);
        } while (self::where('account_number', $number)->exists());

        return $number;
    }
}

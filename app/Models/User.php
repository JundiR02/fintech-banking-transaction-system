<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'transaction_pin',
        'is_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'transaction_pin',
    ];
    // Cek apakah PIN sudah diset
    public function hasTransactionPin(): bool
    {
        return !is_null($this->transaction_pin);
    }

    // Verifikasi PIN
    public function verifyTransactionPin(string $pin): bool
    {
        return Hash::check($pin, $this->transaction_pin);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin'          => 'boolean',
        ];
    }

    // ✅ Relasi ke BankAccount
    public function bankAccount()
    {
        return $this->hasOne(BankAccount::class);
    }

}
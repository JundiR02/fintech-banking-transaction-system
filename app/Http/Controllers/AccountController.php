<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    // Lihat saldo
    public function balance()
    {
        $user = auth()->user();
        $account = $user->bankAccount;

        return response()->json([
            'account_number' => $account->account_number,
            'balance'        => $account->balance
        ]);
    }

    // Deposit manual sementara (untuk testing)
    public function deposit(Request $request)
    {
        $request->validate([
            'account_number' => 'required',
            'amount'         => 'required|numeric|min:1000'
        ]);

        $account = BankAccount::where('account_number', $request->account_number)->first();

        if (!$account) {
            return response()->json([
                'message' => 'Account tidak ditemukan'
            ], 404);
        }

        $account->balance += $request->amount;
        $account->save();

        return response()->json([
            'message'        => 'Deposit berhasil',
            'account_number' => $account->account_number,
            'balance'        => $account->balance
        ]);
    }
}
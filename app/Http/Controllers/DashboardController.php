<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user    = auth()->user();
        $account = $user->bankAccount;

        // 5 transaksi terbaru
        $recentTransactions = $account->transactions()
            ->with('relatedAccount.user')
            ->latest()
            ->take(5)
            ->get();

        // Total uang masuk bulan ini
        $totalIn = $account->transactions()
            ->whereIn('type', ['topup', 'transfer_in'])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        // Total uang keluar bulan ini
        $totalOut = $account->transactions()
            ->whereIn('type', ['transfer_out', 'withdrawal'])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        // Total transaksi bulan ini
        $totalTransactions = $account->transactions()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        return view('dashboard', compact(
            'user',
            'account',
            'recentTransactions',
            'totalIn',
            'totalOut',
            'totalTransactions'
        ));
    }
}

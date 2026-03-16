<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    // Dashboard admin
    public function dashboard()
    {
        $totalUsers        = User::count();
        $totalTransactions = Transaction::count();
        $totalFrozen       = BankAccount::where('status', 'frozen')->count();
        $totalFlagged      = BankAccount::where('status', 'flagged')->count();
        $recentLogs        = ActivityLog::with('user')
                                ->latest()
                                ->take(10)
                                ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalTransactions',
            'totalFrozen',
            'totalFlagged',
            'recentLogs'
        ));
    }

    // List semua user & akun
    public function users()
    {
        $users = User::with('bankAccount')->latest()->paginate(15);
        return view('admin.users', compact('users'));
    }

    // List activity logs
    public function activityLogs(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->severity, fn($q) => $q->where('severity', $request->severity))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(20);

        return view('admin.activity-logs', compact('logs'));
    }

    // Freeze akun
    public function freezeAccount(BankAccount $account)
    {
        $account->update(['status' => 'frozen']);

        // Catat di activity log
        app(\App\Services\FraudDetectionService::class)->logActivity(
            user: $account->user,
            type: 'account_frozen',
            severity: 'high',
            description: "Akun dibekukan oleh admin: " . auth()->user()->name,
            metadata: ['frozen_by' => auth()->id()]
        );

        return back()->with('success', "Akun {$account->account_number} berhasil dibekukan.");
    }

    // Unfreeze akun
    public function unfreezeAccount(BankAccount $account)
    {
        $account->update(['status' => 'active']);

        app(\App\Services\FraudDetectionService::class)->logActivity(
            user: $account->user,
            type: 'account_unfrozen',
            severity: 'medium',
            description: "Akun diaktifkan kembali oleh admin: " . auth()->user()->name,
            metadata: ['unfrozen_by' => auth()->id()]
        );

        return back()->with('success', "Akun {$account->account_number} berhasil diaktifkan.");
    }

    // Detail user
    public function userDetail(User $user)
    {
        $account      = $user->bankAccount;
        $transactions = $account?->transactions()->latest()->paginate(10);
        $activityLogs = ActivityLog::where('user_id', $user->id)->latest()->paginate(10);

        return view('admin.user-detail', compact('user', 'account', 'transactions', 'activityLogs'));
    }
}

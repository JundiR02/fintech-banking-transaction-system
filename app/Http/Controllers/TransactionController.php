<?php


namespace App\Http\Controllers;

use App\Services\TransactionService; 
use Illuminate\Http\Request;
use Exception;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $service) {}

    // Top-up
    public function topUp(Request $request)
    {
        $request->validate(['amount' => 'required|numeric|min:10000']);

        try {
            $account = auth()->user()->bankAccount;
            $trx = $this->service->topUp($account, $request->amount);

            return back()->with('success', "Top-up Rp " . number_format($request->amount) . " berhasil! Ref: {$trx->reference_number}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

   // Transfer
    public function transfer(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string',
            'amount'         => 'required|numeric|min:10000',
            'pin'            => 'required|digits:6',
            'note'           => 'nullable|string|max:255',
        ]);

        try {
            $sender = auth()->user()->bankAccount;
            $trx = $this->service->transfer(
                $sender,
                $request->account_number,
                $request->amount,
                $request->pin,  
                $request->note
            );

            return back()->with('success', "Transfer Rp " . number_format($request->amount, 0, ',', '.') . " berhasil! Ref: {$trx->reference_number}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // Withdraw
    public function withdraw(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:50000',
            'pin'    => 'required|digits:6',
            'note'   => 'nullable|string|max:255',
        ]);

        try {
            $account = auth()->user()->bankAccount;
            $trx = $this->service->withdraw(
                $account,
                $request->amount,
                $request->pin,  
                $request->note
            );

            return back()->with('success', "Penarikan Rp " . number_format($request->amount, 0, ',', '.') . " berhasil! Ref: {$trx->reference_number}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // Riwayat
    public function history()
    {
        $account = auth()->user()->bankAccount;
        
        $transactions = $account->transactions()
            ->with('relatedAccount.user')
            ->latest()
            ->paginate(10);

        return view('history', compact('transactions', 'account'));
    }
}
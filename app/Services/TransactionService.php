<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\Transaction;
use App\Jobs\SendTransactionNotification;
use App\Services\FraudDetectionService;
use Illuminate\Support\Facades\DB;
use Exception;

class TransactionService
{
    
    public function __construct(
        private FraudDetectionService $fraudDetection
    ) {}

    // ==============================
    // TOP-UP
    // ==============================
    public function topUp(BankAccount $account, float $amount, ?string $note = null): Transaction
    {
        if ($amount <= 0) throw new Exception("Nominal top-up tidak valid.");
        if ($amount > 50_000_000) throw new Exception("Nominal top-up melebihi batas.");
        if ($account->status !== 'active') throw new Exception("Akun tidak aktif.");

        return DB::transaction(function () use ($account, $amount, $note) {
            $account = BankAccount::lockForUpdate()->find($account->id);
            $balanceBefore = $account->balance;

            $account->increment('balance', $amount);
            $account->refresh();

            $transaction = Transaction::create([
                'reference_number'   => Transaction::generateReference(),
                'bank_account_id'    => $account->id,
                'related_account_id' => null,
                'type'               => 'topup',
                'amount'             => $amount,
                'balance_before'     => $balanceBefore,
                'balance_after'      => $account->balance,
                'status'             => 'success',
                'note'               => $note ?? 'Top-up saldo',
            ]);

            SendTransactionNotification::dispatch($transaction, $account->user)
                ->delay(now()->addSeconds(5));

            return $transaction;
        });
    }

    // ==============================
    // TRANSFER
    // ==============================
    public function transfer(BankAccount $sender, string $targetAccountNumber, float $amount, ?string $pin = null, ?string $note = null): Transaction
    {
        // Validasi PIN
        $user = $sender->user;
        if (!$user->hasTransactionPin()) throw new Exception("PIN transaksi belum diset. Silakan buat PIN terlebih dahulu.");
        if (!$pin) throw new Exception("PIN transaksi wajib diisi.");

        // ✅ Cek PIN — kalau salah, catat ke fraud detection lalu lempar exception
        if (!$user->verifyTransactionPin($pin)) {
            $this->fraudDetection->checkFailedPin($user);
            throw new Exception("PIN transaksi salah.");
        }

        // Validasi nominal & akun
        if ($amount <= 0) throw new Exception("Nominal transfer tidak valid.");
        if ($amount > 100_000_000) throw new Exception("Nominal transfer melebihi batas.");
        if ($sender->status !== 'active') throw new Exception("Akun pengirim tidak aktif.");
        if ($sender->balance < $amount) throw new Exception("Saldo tidak mencukupi.");

        $receiver = BankAccount::where('account_number', $targetAccountNumber)
            ->where('status', 'active')
            ->first();

        if (!$receiver) throw new Exception("Nomor rekening tujuan tidak ditemukan.");
        if ($sender->id === $receiver->id) throw new Exception("Tidak bisa transfer ke rekening sendiri.");

        // ✅ Cek fraud sebelum transaksi
        $this->fraudDetection->checkTransfer($sender, $receiver, $amount);

        return DB::transaction(function () use ($sender, $receiver, $amount, $note) {
            $sender   = BankAccount::lockForUpdate()->find($sender->id);
            $receiver = BankAccount::lockForUpdate()->find($receiver->id);

            if ($sender->balance < $amount) throw new Exception("Saldo tidak mencukupi.");

            $senderBalanceBefore   = $sender->balance;
            $receiverBalanceBefore = $receiver->balance;

            $sender->decrement('balance', $amount);
            $receiver->increment('balance', $amount);

            $sender->refresh();
            $receiver->refresh();

            $ref = Transaction::generateReference();

            $outTrx = Transaction::create([
                'reference_number'   => $ref,
                'bank_account_id'    => $sender->id,
                'related_account_id' => $receiver->id,
                'type'               => 'transfer_out',
                'amount'             => $amount,
                'balance_before'     => $senderBalanceBefore,
                'balance_after'      => $sender->balance,
                'status'             => 'success',
                'note'               => $note ?? "Transfer ke {$receiver->account_number}",
            ]);

            $inTrx = Transaction::create([
                'reference_number'   => $ref,
                'bank_account_id'    => $receiver->id,
                'related_account_id' => $sender->id,
                'type'               => 'transfer_in',
                'amount'             => $amount,
                'balance_before'     => $receiverBalanceBefore,
                'balance_after'      => $receiver->balance,
                'status'             => 'success',
                'note'               => "Transfer dari {$sender->account_number}",
            ]);

            SendTransactionNotification::dispatch($outTrx, $sender->user)
                ->delay(now()->addSeconds(5));

            SendTransactionNotification::dispatch($inTrx, $receiver->user)
                ->delay(now()->addSeconds(5));

            return $outTrx;
        });
    }

    // ==============================
    // WITHDRAW
    // ==============================
    public function withdraw(BankAccount $account, float $amount, ?string $pin = null, ?string $note = null): Transaction
    {
        // Validasi PIN
        $user = $account->user;
        if (!$user->hasTransactionPin()) throw new Exception("PIN transaksi belum diset. Silakan buat PIN terlebih dahulu.");
        if (!$pin) throw new Exception("PIN transaksi wajib diisi.");

        // ✅ Cek PIN — kalau salah, catat ke fraud detection lalu lempar exception
        if (!$user->verifyTransactionPin($pin)) {
            $this->fraudDetection->checkFailedPin($user);
            throw new Exception("PIN transaksi salah.");
        }

        // Validasi nominal & akun
        if ($amount <= 0) throw new Exception("Nominal penarikan tidak valid.");
        if ($amount > 10_000_000) throw new Exception("Nominal penarikan melebihi batas.");
        if ($account->status !== 'active') throw new Exception("Akun tidak aktif.");
        if ($account->balance < $amount) throw new Exception("Saldo tidak mencukupi.");

        return DB::transaction(function () use ($account, $amount, $note) {
            $account = BankAccount::lockForUpdate()->find($account->id);

            if ($account->balance < $amount) throw new Exception("Saldo tidak mencukupi.");

            $balanceBefore = $account->balance;

            $account->decrement('balance', $amount);
            $account->refresh();

            $transaction = Transaction::create([
                'reference_number'   => Transaction::generateReference(),
                'bank_account_id'    => $account->id,
                'related_account_id' => null,
                'type'               => 'withdrawal',
                'amount'             => $amount,
                'balance_before'     => $balanceBefore,
                'balance_after'      => $account->balance,
                'status'             => 'success',
                'note'               => $note ?? 'Tarik tunai',
            ]);

            SendTransactionNotification::dispatch($transaction, $account->user)
                ->delay(now()->addSeconds(5));

            return $transaction;
        });
    }
}
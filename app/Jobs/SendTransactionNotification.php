<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\TransactionNotificationMail;

class SendTransactionNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Retry jika gagal
    public int $tries = 3;

    // Timeout per job
    public int $timeout = 30;

    public function __construct(
        public Transaction $transaction,
        public User $user
    ) {}

    public function handle(): void
    {
        // Nanti kita isi dengan kirim email
        // Untuk sekarang kita log dulu
         Mail::to($this->user->email)
        ->send(new TransactionNotificationMail($this->transaction, $this->user));

        \Log::info("Notifikasi transaksi", [
            'user'      => $this->user->name,
            'email'     => $this->user->email,
            'type'      => $this->transaction->type,
            'amount'    => $this->transaction->amount,
            'reference' => $this->transaction->reference_number,
        ]);
    }

    // Jika gagal setelah 3x retry
    public function failed(\Throwable $exception): void
    {
        \Log::error("Gagal kirim notifikasi transaksi", [
            'user'      => $this->user->name,
            'reference' => $this->transaction->reference_number,
            'error'     => $exception->getMessage(),
        ]);
    }
}

<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransactionNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Transaction $transaction,
        public User $user
    ) {}

    public function envelope(): Envelope
    {
        $subject = match($this->transaction->type) {
            'topup'        => 'Top-Up Berhasil',
            'transfer_out' => 'Transfer Berhasil',
            'transfer_in'  => 'Dana Masuk',
            'withdrawal'   => 'Penarikan Berhasil',
            default        => 'Notifikasi Transaksi',
        };

        return new Envelope(subject: "[Banking App] {$subject}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.transaction');
    }
}
<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class FraudDetectionService
{
    // ==============================
    // BOBOT SCORE PER RULE
    // ==============================
    private const SCORE_TRANSFER_FREQ_HIGH      = 40; // > 10x / jam
    private const SCORE_TRANSFER_FREQ_MEDIUM    = 20; // > 7x / jam
    private const SCORE_UNIQUE_RECEIVERS_HIGH   = 35; // > 5 rekening berbeda / jam
    private const SCORE_UNIQUE_RECEIVERS_MEDIUM = 15; // > 3 rekening berbeda / jam
    private const SCORE_TOTAL_AMOUNT_HIGH       = 40; // > 20 juta / jam
    private const SCORE_TOTAL_AMOUNT_MEDIUM     = 20; // > 15 juta / jam
    private const SCORE_SUSPICIOUS_AMOUNT       = 10; // nominal ganjil >= 9 juta
    private const SCORE_NEW_RECEIVER_ACCOUNT    = 15; // transfer ke akun < 1 hari

    // ==============================
    // THRESHOLD ACTION
    // ==============================
    private const THRESHOLD_WARNING = 30;
    private const THRESHOLD_REVIEW  = 70;
    private const THRESHOLD_FREEZE  = 90;

    // ==============================
    // BATAS RULE
    // ==============================
    private const MAX_TRANSFER_PER_HOUR          = 10;
    private const WARN_TRANSFER_PER_HOUR         = 7;
    private const MAX_UNIQUE_RECEIVERS_PER_HOUR  = 5;
    private const WARN_UNIQUE_RECEIVERS_PER_HOUR = 3;
    private const MAX_TOTAL_AMOUNT_PER_HOUR      = 20_000_000;
    private const WARN_TOTAL_AMOUNT_PER_HOUR     = 15_000_000;
    private const SUSPICIOUS_AMOUNT              = 9_000_000;
    private const NEW_ACCOUNT_DAYS               = 1;
    private const MAX_FAILED_PIN_ATTEMPTS        = 3;

    // ==============================
    // MAIN: CEK SEMUA RULE & HITUNG SCORE
    // ==============================
    public function checkTransfer(BankAccount $sender, BankAccount $receiver, float $amount): array
    {
        $totalScore = 0;
        $reasons    = [];

        // Rule 1: Frekuensi transfer
        [$score, $reason] = $this->scoreTransferFrequency($sender);
        $totalScore += $score;
        if ($reason) $reasons[] = $reason;

        // Rule 2: Penerima unik
        [$score, $reason] = $this->scoreUniqueReceivers($sender);
        $totalScore += $score;
        if ($reason) $reasons[] = $reason;

        // Rule 3: Total amount
        [$score, $reason] = $this->scoreTotalAmount($sender, $amount);
        $totalScore += $score;
        if ($reason) $reasons[] = $reason;

        // Rule 4: Nominal ganjil
        [$score, $reason] = $this->scoreSuspiciousAmount($sender, $amount);
        $totalScore += $score;
        if ($reason) $reasons[] = $reason;

        // Rule 5: Akun penerima baru
        [$score, $reason] = $this->scoreNewReceiverAccount($sender, $receiver);
        $totalScore += $score;
        if ($reason) $reasons[] = $reason;

        // Tentukan action
        $action = $this->determineAction($totalScore);

        // Simpan log jika ada score
        if ($totalScore > 0) {
            $this->logActivity(
                user: $sender->user,
                type: $action === 'freeze' ? 'fraud_detected' : 'suspicious_transfer',
                severity: $this->scoreSeverity($totalScore),
                description: "Risk score: {$totalScore}. Action: {$action}. Rules: " . implode(', ', $reasons),
                metadata: [
                    'risk_score' => $totalScore,
                    'action'     => $action,
                    'reasons'    => $reasons,
                    'amount'     => $amount,
                    'receiver'   => $receiver->account_number,
                ]
            );
        }

        // Eksekusi action
        if ($action === 'freeze') {
            $sender->update(['status' => 'frozen']);
            throw new \Exception("Transaksi diblokir (risk score: {$totalScore}/100). Akun dibekukan sementara. Hubungi CS.");
        }

        if ($action === 'review') {
            // Transaksi tetap jalan, akun di-flag untuk review
            $sender->update(['status' => 'flagged']);
        }

        // action 'warning' → transaksi jalan, hanya dicatat
        // action 'allow'   → transaksi jalan normal

        return [
            'score'   => $totalScore,
            'action'  => $action,
            'reasons' => $reasons,
        ];
    }

    // ==============================
    // RULE 1: Frekuensi transfer / jam
    // ==============================
    private function scoreTransferFrequency(BankAccount $account): array
    {
        $count = Transaction::where('bank_account_id', $account->id)
            ->where('type', 'transfer_out')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($count >= self::MAX_TRANSFER_PER_HOUR) {
            return [self::SCORE_TRANSFER_FREQ_HIGH, "Transfer {$count}x/jam (limit: " . self::MAX_TRANSFER_PER_HOUR . "x)"];
        }

        if ($count >= self::WARN_TRANSFER_PER_HOUR) {
            return [self::SCORE_TRANSFER_FREQ_MEDIUM, "Transfer {$count}x/jam (mendekati limit)"];
        }

        return [0, null];
    }

    // ==============================
    // RULE 2: Penerima unik / jam
    // ==============================
    private function scoreUniqueReceivers(BankAccount $account): array
    {
        $unique = Transaction::where('bank_account_id', $account->id)
            ->where('type', 'transfer_out')
            ->where('created_at', '>=', now()->subHour())
            ->distinct('related_account_id')
            ->count('related_account_id');

        if ($unique >= self::MAX_UNIQUE_RECEIVERS_PER_HOUR) {
            return [self::SCORE_UNIQUE_RECEIVERS_HIGH, "{$unique} rekening berbeda/jam (limit: " . self::MAX_UNIQUE_RECEIVERS_PER_HOUR . ")"];
        }

        if ($unique >= self::WARN_UNIQUE_RECEIVERS_PER_HOUR) {
            return [self::SCORE_UNIQUE_RECEIVERS_MEDIUM, "{$unique} rekening berbeda/jam (mendekati limit)"];
        }

        return [0, null];
    }

    // ==============================
    // RULE 3: Total amount / jam
    // ==============================
    private function scoreTotalAmount(BankAccount $account, float $incomingAmount): array
    {
        $totalSent = Transaction::where('bank_account_id', $account->id)
            ->where('type', 'transfer_out')
            ->where('created_at', '>=', now()->subHour())
            ->sum('amount');

        $total = $totalSent + $incomingAmount;

        if ($total > self::MAX_TOTAL_AMOUNT_PER_HOUR) {
            return [self::SCORE_TOTAL_AMOUNT_HIGH, "Total transfer Rp " . number_format($total, 0, ',', '.') . "/jam (limit Rp 20jt)"];
        }

        if ($total > self::WARN_TOTAL_AMOUNT_PER_HOUR) {
            return [self::SCORE_TOTAL_AMOUNT_MEDIUM, "Total transfer Rp " . number_format($total, 0, ',', '.') . "/jam (mendekati limit)"];
        }

        return [0, null];
    }

    // ==============================
    // RULE 4: Nominal ganjil
    // ==============================
    private function scoreSuspiciousAmount(BankAccount $account, float $amount): array
    {
        if ($amount >= self::SUSPICIOUS_AMOUNT) {
            return [self::SCORE_SUSPICIOUS_AMOUNT, "Nominal Rp " . number_format($amount, 0, ',', '.') . " (mendekati batas maks)"];
        }

        return [0, null];
    }

    // ==============================
    // RULE 5: Akun penerima baru
    // ==============================
    private function scoreNewReceiverAccount(BankAccount $sender, BankAccount $receiver): array
    {
        $isNew = $receiver->created_at->diffInDays(now()) < self::NEW_ACCOUNT_DAYS;

        if ($isNew) {
            return [self::SCORE_NEW_RECEIVER_ACCOUNT, "Transfer ke akun baru (< 1 hari): {$receiver->account_number}"];
        }

        return [0, null];
    }

    // ==============================
    // RULE 6: Salah PIN berkali-kali
    // ==============================
    public function checkFailedPin(User $user): void
    {
        $attempts = ActivityLog::where('user_id', $user->id)
            ->where('type', 'failed_pin')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();

        $this->logActivity(
            user: $user,
            type: 'failed_pin',
            severity: $attempts >= 2 ? 'high' : 'low',
            description: "Percobaan PIN salah ke-" . ($attempts + 1) . " dalam 10 menit.",
            metadata: ['attempts' => $attempts + 1]
        );

        if ($attempts >= self::MAX_FAILED_PIN_ATTEMPTS) {
            $user->bankAccount->update(['status' => 'frozen']);
            throw new \Exception("Akun dibekukan karena terlalu banyak percobaan PIN salah. Hubungi CS.");
        }
    }

    // ==============================
    // HELPER: Tentukan action dari score
    // ==============================
    private function determineAction(int $score): string
    {
        if ($score >= self::THRESHOLD_FREEZE)  return 'freeze';
        if ($score >= self::THRESHOLD_REVIEW)  return 'review';
        if ($score >= self::THRESHOLD_WARNING) return 'warning';
        return 'allow';
    }

    // ==============================
    // HELPER: Severity dari score
    // ==============================
    private function scoreSeverity(int $score): string
    {
        if ($score >= self::THRESHOLD_FREEZE)  return 'critical';
        if ($score >= self::THRESHOLD_REVIEW)  return 'high';
        if ($score >= self::THRESHOLD_WARNING) return 'medium';
        return 'low';
    }

    // ==============================
    // HELPER: Simpan activity log
    // ==============================
    public function logActivity(User $user, string $type, string $severity, string $description, array $metadata = []): void
    {
        ActivityLog::create([
            'user_id'     => $user->id,
            'type'        => $type,
            'severity'    => $severity,
            'description' => $description,
            'metadata'    => $metadata,
            'ip_address'  => request()->ip(),
        ]);

        Log::warning("[$severity] $type - {$user->email}: $description", $metadata);
    }
}
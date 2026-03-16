<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Transaksi</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 30px 20px; color: #333; }
        .wrapper { max-width: 520px; margin: 0 auto; }

        /* Header */
        .header { background: #1a73e8; border-radius: 12px 12px 0 0; padding: 28px 32px; text-align: center; }
        .header .logo { font-size: 22px; font-weight: bold; color: white; margin-bottom: 4px; }
        .header .tagline { font-size: 12px; color: rgba(255,255,255,0.7); }

        /* Body */
        .body { background: white; padding: 32px; }
        .greeting { font-size: 16px; margin-bottom: 20px; color: #333; }

        /* Transaction Card */
        .trx-card { border-radius: 10px; padding: 20px; margin-bottom: 24px; text-align: center; }
        .trx-card.in  { background: #e8f5e9; border: 1px solid #a5d6a7; }
        .trx-card.out { background: #fce4ec; border: 1px solid #ef9a9a; }
        .trx-card .trx-icon { font-size: 36px; margin-bottom: 8px; }
        .trx-card .trx-type { font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .trx-card.in  .trx-type { color: #2e7d32; }
        .trx-card.out .trx-type { color: #c62828; }
        .trx-card .trx-amount { font-size: 32px; font-weight: bold; margin-bottom: 4px; }
        .trx-card.in  .trx-amount { color: #2e7d32; }
        .trx-card.out .trx-amount { color: #c62828; }
        .trx-card .trx-ref { font-size: 11px; color: #999; font-family: monospace; }

        /* Detail Table */
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 14px; }
        .detail-table tr { border-bottom: 1px solid #f0f0f0; }
        .detail-table tr:last-child { border-bottom: none; }
        .detail-table td { padding: 10px 0; }
        .detail-table td:first-child { color: #888; width: 40%; }
        .detail-table td:last-child { font-weight: 600; text-align: right; }

        /* Balance Info */
        .balance-info { background: #f8f9fa; border-radius: 8px; padding: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; }
        .balance-info .bal-item { text-align: center; }
        .balance-info .bal-label { font-size: 11px; color: #888; margin-bottom: 4px; }
        .balance-info .bal-value { font-size: 15px; font-weight: bold; }
        .bal-before { color: #666; }
        .bal-after  { color: #1a73e8; }

        /* Warning */
        .warning { background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; padding: 12px 16px; font-size: 12px; color: #e65100; margin-bottom: 24px; }

        /* Footer */
        .footer { background: #f8f9fa; border-radius: 0 0 12px 12px; padding: 20px 32px; text-align: center; font-size: 12px; color: #aaa; }
        .footer a { color: #1a73e8; text-decoration: none; }
    </style>
</head>
<body>
<div class="wrapper">

    {{-- Header --}}
    <div class="header">
        <div class="logo">🏦 Banking App</div>
        <div class="tagline">Notifikasi Transaksi</div>
    </div>

    {{-- Body --}}
    <div class="body">
        <p class="greeting">Halo, <strong>{{ $user->name }}</strong>!</p>

        {{-- Transaction Card --}}
        @php
            $isIn = in_array($transaction->type, ['topup', 'transfer_in']);
        @endphp

        <div class="trx-card {{ $isIn ? 'in' : 'out' }}">
            <div class="trx-icon">
                @switch($transaction->type)
                    @case('topup')        💰 @break
                    @case('transfer_in')  ↙️ @break
                    @case('transfer_out') ↗️ @break
                    @case('withdrawal')   🏧 @break
                @endswitch
            </div>
            <div class="trx-type">
                @switch($transaction->type)
                    @case('topup')        Top-Up Berhasil    @break
                    @case('transfer_in')  Dana Masuk         @break
                    @case('transfer_out') Transfer Berhasil  @break
                    @case('withdrawal')   Penarikan Berhasil @break
                @endswitch
            </div>
            <div class="trx-amount">
                {{ $isIn ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
            </div>
            <div class="trx-ref">Ref: {{ $transaction->reference_number }}</div>
        </div>

        {{-- Detail --}}
        <table class="detail-table">
            <tr>
                <td>Tanggal</td>
                <td>{{ $transaction->created_at->format('d M Y, H:i') }} WIB</td>
            </tr>
            <tr>
                <td>No. Rekening</td>
                <td>{{ $user->bankAccount->account_number }}</td>
            </tr>
            @if($transaction->relatedAccount)
            <tr>
                <td>{{ $isIn ? 'Dari' : 'Ke' }}</td>
                <td>
                    {{ $transaction->relatedAccount->user->name ?? '-' }}
                    ({{ $transaction->relatedAccount->account_number }})
                </td>
            </tr>
            @endif
            @if($transaction->note)
            <tr>
                <td>Catatan</td>
                <td>{{ $transaction->note }}</td>
            </tr>
            @endif
            <tr>
                <td>Status</td>
                <td style="color:#2e7d32;">✓ Berhasil</td>
            </tr>
        </table>

        {{-- Saldo --}}
        <div class="balance-info">
            <div class="bal-item">
                <div class="bal-label">Saldo Sebelum</div>
                <div class="bal-value bal-before">Rp {{ number_format($transaction->balance_before, 0, ',', '.') }}</div>
            </div>
            <div class="bal-item" style="font-size:20px;color:#ddd;padding-top:12px;">→</div>
            <div class="bal-item">
                <div class="bal-label">Saldo Sekarang</div>
                <div class="bal-value bal-after">Rp {{ number_format($transaction->balance_after, 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- Warning --}}
        <div class="warning">
            ⚠️ Jika kamu tidak merasa melakukan transaksi ini, segera hubungi CS kami atau bekukan akun kamu melalui aplikasi.
        </div>
    </div>

    {{-- Footer --}}
    <div class="footer">
        <p>Email ini dikirim otomatis, mohon tidak membalas.</p>
        <p style="margin-top:6px;">© {{ date('Y') }} Banking App. All rights reserved.</p>
    </div>

</div>
</body>
</html>
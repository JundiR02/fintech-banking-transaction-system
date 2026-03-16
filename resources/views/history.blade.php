<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 30px 20px; color: #333; }
        .container { max-width: 900px; margin: 0 auto; }
        .account-card { background: #1a73e8; color: white; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .account-card h2 { font-size: 14px; opacity: 0.85; margin-bottom: 6px; }
        .account-card .balance { font-size: 32px; font-weight: bold; margin-bottom: 12px; }
        .account-card .account-number { font-size: 13px; opacity: 0.8; }
        .nav-links { display: flex; gap: 10px; margin-bottom: 24px; }
        .nav-links a { padding: 8px 18px; background: white; border-radius: 8px; text-decoration: none; color: #1a73e8; font-size: 14px; font-weight: bold; border: 1px solid #ddd; }
        .nav-links a:hover { background: #e8f0fe; }
        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .card h3 { font-size: 16px; margin-bottom: 16px; color: #333; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; padding: 10px 12px; background: #f8f9fa; color: #666; font-weight: 600; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; white-space: nowrap; }
        .badge-topup { background: #e8f5e9; color: #2e7d32; }
        .badge-transfer_in { background: #e3f2fd; color: #1565c0; }
        .badge-transfer_out { background: #fff3e0; color: #e65100; }
        .badge-withdrawal { background: #fce4ec; color: #c62828; }
        .amount-in { color: #2e7d32; font-weight: bold; }
        .amount-out { color: #c62828; font-weight: bold; }
        .ref { font-size: 11px; color: #999; font-family: monospace; margin-top: 3px; }
        .note { color: #444; }
        .note small { color: #999; display: block; margin-top: 2px; }
        .empty { text-align: center; padding: 40px; color: #aaa; font-size: 15px; }
        .pagination-wrapper { margin-top: 20px; display: flex; justify-content: center; }
    </style>
</head>
<body>
<div class="container">

    {{-- Info Rekening --}}
    <div class="account-card">
        <h2>Saldo Tersedia</h2>
        <div class="balance">Rp {{ number_format($account->balance, 0, ',', '.') }}</div>
        <div class="account-number">No. Rekening: {{ $account->account_number }}</div>
    </div>

    {{-- Navigasi --}}
    <div class="nav-links">
        <a href="{{ url('/topup') }}">+ Top-Up</a>
        <a href="{{ url('/transfer') }}">Transfer</a>
        <a href="{{ url('/withdraw') }}">Tarik Tunai</a>
    </div>

    {{-- Tabel Transaksi --}}
    <div class="card">
        <h3>Riwayat Transaksi</h3>

        @if($transactions->isEmpty())
            <div class="empty">Belum ada transaksi.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>Keterangan</th>
                        <th style="text-align:right">Nominal</th>
                        <th style="text-align:right">Saldo Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $trx)
                    <tr>
                        <td>
                            {{ $trx->created_at->format('d M Y') }}<br>
                            <small style="color:#aaa">{{ $trx->created_at->format('H:i') }}</small>
                        </td>
                        <td>
                            <span class="badge badge-{{ $trx->type }}">
                                @switch($trx->type)
                                    @case('topup') Top-Up @break
                                    @case('transfer_in') Transfer Masuk @break
                                    @case('transfer_out') Transfer Keluar @break
                                    @case('withdrawal') Tarik Tunai @break
                                @endswitch
                            </span>
                            <div class="ref">{{ $trx->reference_number }}</div>
                        </td>
                        <td class="note">
                            {{ $trx->note }}
                            @if($trx->relatedAccount)
                                <small>
                                    @if($trx->type === 'transfer_in')
                                        Dari: {{ $trx->relatedAccount->user->name ?? '-' }}
                                        ({{ $trx->relatedAccount->account_number }})
                                    @elseif($trx->type === 'transfer_out')
                                        Ke: {{ $trx->relatedAccount->user->name ?? '-' }}
                                        ({{ $trx->relatedAccount->account_number }})
                                    @endif
                                </small>
                            @endif
                        </td>
                        <td style="text-align:right">
                            @if(in_array($trx->type, ['topup', 'transfer_in']))
                                <span class="amount-in">+ Rp {{ number_format($trx->amount, 0, ',', '.') }}</span>
                            @else
                                <span class="amount-out">- Rp {{ number_format($trx->amount, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            Rp {{ number_format($trx->balance_after, 0, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="pagination-wrapper">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>
</body>
</html>
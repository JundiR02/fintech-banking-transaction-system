<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Detail User</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; color: #333; display: flex; min-height: 100vh; }
        .sidebar { width: 220px; background: #1a1a2e; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar .logo { font-size: 18px; font-weight: bold; padding: 0 24px 24px; border-bottom: 1px solid #ffffff1a; color: #e2b714; }
        .sidebar nav { margin-top: 16px; }
        .sidebar nav a { display: block; padding: 12px 24px; color: #ffffffaa; text-decoration: none; font-size: 14px; }
        .sidebar nav a:hover, .sidebar nav a.active { background: #ffffff1a; color: white; border-left: 3px solid #e2b714; }
        .sidebar .admin-info { padding: 16px 24px; border-top: 1px solid #ffffff1a; position: absolute; bottom: 0; width: 220px; font-size: 12px; color: #ffffff66; }
        .main { flex: 1; padding: 30px; overflow-y: auto; }

        .back-link { font-size: 13px; color: #1a73e8; text-decoration: none; display: inline-block; margin-bottom: 16px; }
        .back-link:hover { text-decoration: underline; }

        .profile-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; }
        .profile-info h2 { font-size: 20px; margin-bottom: 4px; }
        .profile-info p { font-size: 13px; color: #888; margin-bottom: 2px; }

        .account-card { background: linear-gradient(135deg, #1a73e8, #0d47a1); color: white; border-radius: 12px; padding: 20px 24px; min-width: 260px; }
        .account-card .bal-label { font-size: 12px; opacity: 0.8; margin-bottom: 4px; }
        .account-card .bal-value { font-size: 26px; font-weight: bold; margin-bottom: 12px; }
        .account-card .acc-number { font-size: 12px; opacity: 0.75; }

        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; margin-top: 8px; }
        .status-active  { background: #e8f5e9; color: #2e7d32; }
        .status-flagged { background: #fff3e0; color: #e65100; }
        .status-frozen  { background: #fce4ec; color: #c62828; }

        .actions { display: flex; gap: 8px; margin-top: 12px; }
        .btn { padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: bold; cursor: pointer; border: none; }
        .btn-freeze   { background: #fce4ec; color: #c62828; }
        .btn-unfreeze { background: #e8f5e9; color: #2e7d32; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .card h3 { font-size: 15px; font-weight: bold; margin-bottom: 16px; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 8px 10px; background: #f8f9fa; color: #666; font-weight: 600; border-bottom: 2px solid #eee; }
        td { padding: 10px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }

        .badge { display: inline-block; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .badge-low      { background: #e8f5e9; color: #2e7d32; }
        .badge-medium   { background: #fff3e0; color: #e65100; }
        .badge-high     { background: #fce4ec; color: #c62828; }
        .badge-critical { background: #c62828; color: white; }
        .amount-in  { color: #2e7d32; font-weight: bold; }
        .amount-out { color: #c62828; font-weight: bold; }

        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }
        .pagination-wrapper { margin-top: 16px; display: flex; justify-content: center; }
        .empty { text-align: center; padding: 20px; color: #aaa; font-size: 13px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="logo">🏦 BankAdmin</div>
    <nav>
        <a href="{{ route('admin.dashboard') }}">📊 Dashboard</a>
        <a href="{{ route('admin.users') }}" class="active">👥 Users</a>
        <a href="{{ route('admin.activity.logs') }}">🔍 Activity Logs</a>
        <a href="{{ route('dashboard') }}">← Kembali ke App</a>
    </nav>
    <div class="admin-info">Login sebagai:<br><strong style="color:white">{{ auth()->user()->name }}</strong></div>
</div>

<div class="main">
    <a href="{{ route('admin.users') }}" class="back-link">← Kembali ke daftar user</a>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    {{-- Profile & Account Card --}}
    <div class="profile-card">
        <div class="profile-info">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
            <p>Bergabung: {{ $user->created_at->format('d M Y') }}</p>
            <p>PIN: {{ $user->hasTransactionPin() ? '✓ Sudah diset' : '✗ Belum diset' }}</p>
            @if($account)
                <span class="status-badge status-{{ $account->status }}">{{ strtoupper($account->status) }}</span>
            @endif

            {{-- Aksi freeze/unfreeze --}}
            @if($account)
            <div class="actions">
                @if($account->status === 'frozen')
                    <form method="POST" action="{{ route('admin.account.unfreeze', $account) }}">
                        @csrf
                        <button type="submit" class="btn btn-unfreeze">✓ Unfreeze Akun</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.account.freeze', $account) }}">
                        @csrf
                        <button type="submit" class="btn btn-freeze" onclick="return confirm('Yakin freeze akun ini?')">✕ Freeze Akun</button>
                    </form>
                @endif
            </div>
            @endif
        </div>

        {{-- Account Card --}}
        @if($account)
        <div class="account-card">
            <div class="bal-label">Saldo</div>
            <div class="bal-value">Rp {{ number_format($account->balance, 0, ',', '.') }}</div>
            <div class="acc-number">No. Rek: {{ $account->account_number }}</div>
        </div>
        @endif
    </div>

    {{-- Transaksi & Activity Log --}}
    <div class="grid-2">

        {{-- Transaksi Terakhir --}}
        <div class="card">
            <h3>📋 Transaksi Terakhir</h3>
            @if($transactions && $transactions->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th style="text-align:right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $trx)
                        <tr>
                            <td style="font-size:11px;color:#aaa;">{{ $trx->created_at->format('d M, H:i') }}</td>
                            <td>
                                @switch($trx->type)
                                    @case('topup') Top-Up @break
                                    @case('transfer_in') Transfer Masuk @break
                                    @case('transfer_out') Transfer Keluar @break
                                    @case('withdrawal') Tarik Tunai @break
                                @endswitch
                            </td>
                            <td style="text-align:right">
                                @if(in_array($trx->type, ['topup', 'transfer_in']))
                                    <span class="amount-in">+{{ number_format($trx->amount, 0, ',', '.') }}</span>
                                @else
                                    <span class="amount-out">-{{ number_format($trx->amount, 0, ',', '.') }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="pagination-wrapper">{{ $transactions->links() }}</div>
            @else
                <div class="empty">Belum ada transaksi.</div>
            @endif
        </div>

        {{-- Activity Logs --}}
        <div class="card">
            <h3>🔍 Activity Logs</h3>
            @if($activityLogs->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Severity</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activityLogs as $log)
                        <tr>
                            <td style="font-size:11px;color:#aaa;white-space:nowrap;">{{ $log->created_at->format('d M, H:i') }}</td>
                            <td><span class="badge badge-{{ $log->severity }}">{{ strtoupper($log->severity) }}</span></td>
                            <td style="font-size:12px;">{{ Str::limit($log->description, 60) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="pagination-wrapper">{{ $activityLogs->links() }}</div>
            @else
                <div class="empty">Belum ada activity log.</div>
            @endif
        </div>

    </div>
</div>

</body>
</html>
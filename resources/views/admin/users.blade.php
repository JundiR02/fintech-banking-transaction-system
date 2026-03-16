<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Users</title>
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
        .main h1 { font-size: 22px; margin-bottom: 6px; }
        .subtitle { font-size: 13px; color: #888; margin-bottom: 24px; }
        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 16px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; padding: 10px 12px; background: #f8f9fa; color: #666; font-weight: 600; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }

        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .status-active  { background: #e8f5e9; color: #2e7d32; }
        .status-flagged { background: #fff3e0; color: #e65100; }
        .status-frozen  { background: #fce4ec; color: #c62828; }
        .status-closed  { background: #f5f5f5; color: #999; }

        .btn { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; cursor: pointer; border: none; text-decoration: none; display: inline-block; }
        .btn-detail  { background: #e8f0fe; color: #1a73e8; }
        .btn-freeze  { background: #fce4ec; color: #c62828; }
        .btn-unfreeze{ background: #e8f5e9; color: #2e7d32; }
        .btn:hover { opacity: 0.8; }

        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }
        .pagination-wrapper { margin-top: 20px; display: flex; justify-content: center; }
        .empty { text-align: center; padding: 30px; color: #aaa; }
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
    <h1>👥 Manajemen Users</h1>
    <p class="subtitle">Total {{ $users->total() }} user terdaftar</p>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. Rekening</th>
                    <th>Saldo</th>
                    <th>Status</th>
                    <th>PIN</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td style="color:#aaa;font-size:12px;">{{ $user->id }}</td>
                    <td>
                        <strong>{{ $user->name }}</strong>
                        @if($user->is_admin)
                            <span style="background:#e2b714;color:#333;font-size:10px;padding:2px 6px;border-radius:4px;margin-left:4px;">ADMIN</span>
                        @endif
                    </td>
                    <td style="font-size:13px;color:#666;">{{ $user->email }}</td>
                    <td style="font-family:monospace;font-size:13px;">{{ $user->bankAccount?->account_number ?? '-' }}</td>
                    <td>Rp {{ number_format($user->bankAccount?->balance ?? 0, 0, ',', '.') }}</td>
                    <td>
                        @if($user->bankAccount)
                            <span class="status-badge status-{{ $user->bankAccount->status }}">
                                {{ strtoupper($user->bankAccount->status) }}
                            </span>
                        @else
                            <span style="color:#aaa;font-size:12px;">-</span>
                        @endif
                    </td>
                    <td>
                        @if($user->hasTransactionPin())
                            <span style="color:#2e7d32;font-size:12px;">✓ Set</span>
                        @else
                            <span style="color:#e65100;font-size:12px;">✗ Belum</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.user.detail', $user) }}" class="btn btn-detail">Detail</a>

                        @if($user->bankAccount)
                            @if($user->bankAccount->status === 'frozen')
                                <form method="POST" action="{{ route('admin.account.unfreeze', $user->bankAccount) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-unfreeze">Unfreeze</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.account.freeze', $user->bankAccount) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-freeze" onclick="return confirm('Freeze akun {{ $user->name }}?')">Freeze</button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada user.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrapper">{{ $users->links() }}</div>
    </div>
</div>

</body>
</html>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; color: #333; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 220px; background: #1a1a2e; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar .logo { font-size: 18px; font-weight: bold; padding: 0 24px 24px; border-bottom: 1px solid #ffffff1a; color: #e2b714; }
        .sidebar nav { margin-top: 16px; }
        .sidebar nav a { display: block; padding: 12px 24px; color: #ffffffaa; text-decoration: none; font-size: 14px; transition: all 0.2s; }
        .sidebar nav a:hover, .sidebar nav a.active { background: #ffffff1a; color: white; border-left: 3px solid #e2b714; }
        .sidebar .admin-info { padding: 16px 24px; margin-top: auto; border-top: 1px solid #ffffff1a; font-size: 12px; color: #ffffff66; position: absolute; bottom: 0; width: 220px; }

        /* Main */
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .main h1 { font-size: 22px; margin-bottom: 6px; }
        .main .subtitle { font-size: 13px; color: #888; margin-bottom: 24px; }

        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .stat-card .label { font-size: 12px; color: #888; font-weight: 600; text-transform: uppercase; margin-bottom: 8px; }
        .stat-card .value { font-size: 28px; font-weight: bold; }
        .stat-card .desc { font-size: 12px; color: #aaa; margin-top: 4px; }
        .value-blue { color: #1a73e8; }
        .value-green { color: #2e7d32; }
        .value-red { color: #c62828; }
        .value-orange { color: #e65100; }

        /* Card */
        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 16px; font-weight: bold; }
        .card-header a { font-size: 13px; color: #1a73e8; text-decoration: none; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; padding: 10px 12px; background: #f8f9fa; color: #666; font-weight: 600; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }

        /* Badge severity */
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .badge-low      { background: #e8f5e9; color: #2e7d32; }
        .badge-medium   { background: #fff3e0; color: #e65100; }
        .badge-high     { background: #fce4ec; color: #c62828; }
        .badge-critical { background: #c62828; color: white; }

        .empty { text-align: center; padding: 30px; color: #aaa; font-size: 14px; }
    </style>
</head>
<body>

{{-- Sidebar --}}
<div class="sidebar">
    <div class="logo">🏦 BankAdmin</div>
    <nav>
        <a href="{{ route('admin.dashboard') }}" class="active">📊 Dashboard</a>
        <a href="{{ route('admin.users') }}">👥 Users</a>
        <a href="{{ route('admin.activity.logs') }}">🔍 Activity Logs</a>
        <a href="{{ route('dashboard') }}">← Kembali ke App</a>
    </nav>
    <div class="admin-info">
        Login sebagai:<br>
        <strong style="color:white">{{ auth()->user()->name }}</strong>
    </div>
</div>

{{-- Main --}}
<div class="main">
    <h1>Admin Dashboard</h1>
    <p class="subtitle">{{ now()->translatedFormat('d F Y, H:i') }}</p>

    @if(session('success'))
        <div style="background:#e8f5e9;color:#2e7d32;border:1px solid #a5d6a7;border-radius:8px;padding:12px 16px;margin-bottom:16px;font-size:14px;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Stats --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Users</div>
            <div class="value value-blue">{{ $totalUsers }}</div>
            <div class="desc">Terdaftar</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Transaksi</div>
            <div class="value value-green">{{ number_format($totalTransactions) }}</div>
            <div class="desc">Semua waktu</div>
        </div>
        <div class="stat-card">
            <div class="label">Akun Flagged</div>
            <div class="value value-orange">{{ $totalFlagged }}</div>
            <div class="desc">Perlu review</div>
        </div>
        <div class="stat-card">
            <div class="label">Akun Frozen</div>
            <div class="value value-red">{{ $totalFrozen }}</div>
            <div class="desc">Dibekukan</div>
        </div>
    </div>

    {{-- Recent Activity Logs --}}
    <div class="card">
        <div class="card-header">
            <h3>🔍 Activity Log Terbaru</h3>
            <a href="{{ route('admin.activity.logs') }}">Lihat semua →</a>
        </div>

        @if($recentLogs->isEmpty())
            <div class="empty">Belum ada activity log.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Tipe</th>
                        <th>Severity</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentLogs as $log)
                    <tr>
                        <td style="font-size:12px;color:#aaa;">{{ $log->created_at->format('d M, H:i') }}</td>
                        <td>
                            <a href="{{ route('admin.user.detail', $log->user) }}" style="color:#1a73e8;text-decoration:none;">
                                {{ $log->user->name }}
                            </a>
                        </td>
                        <td style="font-size:12px;font-family:monospace;">{{ $log->type }}</td>
                        <td><span class="badge badge-{{ $log->severity }}">{{ strtoupper($log->severity) }}</span></td>
                        <td style="font-size:13px;max-width:300px;">{{ Str::limit($log->description, 80) }}</td>
                        <td style="font-size:12px;color:#aaa;">{{ $log->ip_address }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

</body>
</html>
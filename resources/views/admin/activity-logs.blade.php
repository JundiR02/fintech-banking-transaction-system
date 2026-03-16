<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Activity Logs</title>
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

        .filters { display: flex; gap: 10px; margin-bottom: 16px; }
        .filters select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; outline: none; }
        .filters button { padding: 8px 16px; background: #1a73e8; color: white; border: none; border-radius: 8px; font-size: 13px; cursor: pointer; }

        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 10px 12px; background: #f8f9fa; color: #666; font-weight: 600; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .badge-low      { background: #e8f5e9; color: #2e7d32; }
        .badge-medium   { background: #fff3e0; color: #e65100; }
        .badge-high     { background: #fce4ec; color: #c62828; }
        .badge-critical { background: #c62828; color: white; }

        .metadata { font-size: 11px; color: #999; font-family: monospace; margin-top: 4px; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; max-width: 300px; word-break: break-all; }
        .pagination-wrapper { margin-top: 20px; display: flex; justify-content: center; }
        .empty { text-align: center; padding: 30px; color: #aaa; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="logo">🏦 BankAdmin</div>
    <nav>
        <a href="{{ route('admin.dashboard') }}">📊 Dashboard</a>
        <a href="{{ route('admin.users') }}">👥 Users</a>
        <a href="{{ route('admin.activity.logs') }}" class="active">🔍 Activity Logs</a>
        <a href="{{ route('dashboard') }}">← Kembali ke App</a>
    </nav>
    <div class="admin-info">Login sebagai:<br><strong style="color:white">{{ auth()->user()->name }}</strong></div>
</div>

<div class="main">
    <h1>🔍 Activity Logs</h1>
    <p class="subtitle">Monitor aktivitas mencurigakan & fraud detection</p>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.activity.logs') }}">
        <div class="filters">
            <select name="severity">
                <option value="">Semua Severity</option>
                <option value="low"      {{ request('severity') === 'low'      ? 'selected' : '' }}>Low</option>
                <option value="medium"   {{ request('severity') === 'medium'   ? 'selected' : '' }}>Medium</option>
                <option value="high"     {{ request('severity') === 'high'     ? 'selected' : '' }}>High</option>
                <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
            </select>
            <select name="type">
                <option value="">Semua Tipe</option>
                <option value="fraud_detected"    {{ request('type') === 'fraud_detected'    ? 'selected' : '' }}>Fraud Detected</option>
                <option value="suspicious_transfer"{{ request('type') === 'suspicious_transfer'? 'selected' : '' }}>Suspicious Transfer</option>
                <option value="failed_pin"        {{ request('type') === 'failed_pin'        ? 'selected' : '' }}>Failed PIN</option>
                <option value="account_frozen"    {{ request('type') === 'account_frozen'    ? 'selected' : '' }}>Account Frozen</option>
                <option value="account_unfrozen"  {{ request('type') === 'account_unfrozen'  ? 'selected' : '' }}>Account Unfrozen</option>
            </select>
            <button type="submit">Filter</button>
            <a href="{{ route('admin.activity.logs') }}" style="padding:8px 16px;border:1px solid #ddd;border-radius:8px;font-size:13px;color:#666;text-decoration:none;">Reset</a>
        </div>
    </form>

    <div class="card">
        @if($logs->isEmpty())
            <div class="empty">Belum ada activity log.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Tipe</th>
                        <th>Severity</th>
                        <th>Deskripsi & Metadata</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                    <tr>
                        <td style="color:#aaa;font-size:12px;white-space:nowrap;">
                            {{ $log->created_at->format('d M Y') }}<br>
                            {{ $log->created_at->format('H:i:s') }}
                        </td>
                        <td>
                            <a href="{{ route('admin.user.detail', $log->user) }}" style="color:#1a73e8;text-decoration:none;font-weight:600;">
                                {{ $log->user->name }}
                            </a>
                            <br>
                            <span style="font-size:11px;color:#aaa;">{{ $log->user->email }}</span>
                        </td>
                        <td style="font-family:monospace;font-size:12px;">{{ $log->type }}</td>
                        <td><span class="badge badge-{{ $log->severity }}">{{ strtoupper($log->severity) }}</span></td>
                        <td>
                            {{ $log->description }}
                            @if($log->metadata)
                                <div class="metadata">{{ json_encode($log->metadata, JSON_PRETTY_PRINT) }}</div>
                            @endif
                        </td>
                        <td style="font-size:12px;color:#aaa;">{{ $log->ip_address }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="pagination-wrapper">{{ $logs->links() }}</div>
        @endif
    </div>
</div>

</body>
</html>
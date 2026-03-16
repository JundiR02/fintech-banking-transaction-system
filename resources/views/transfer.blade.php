<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 30px 20px; color: #333; }
        .container { max-width: 480px; margin: 0 auto; }

        .account-card { background: #1a73e8; color: white; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .account-card h2 { font-size: 14px; opacity: 0.85; margin-bottom: 6px; }
        .account-card .balance { font-size: 32px; font-weight: bold; margin-bottom: 12px; }
        .account-card .account-number { font-size: 13px; opacity: 0.8; }

        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .card h3 { font-size: 18px; font-weight: bold; margin-bottom: 20px; color: #333; }

        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }
        .alert-error { background: #fce4ec; color: #c62828; border: 1px solid #ef9a9a; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 6px; }
        .form-group input { width: 100%; padding: 12px 14px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; outline: none; transition: border 0.2s; }
        .form-group input:focus { border-color: #1a73e8; }
        .form-error { color: #c62828; font-size: 12px; margin-top: 4px; }

        .nominal-shortcuts { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
        .nominal-shortcuts button { padding: 6px 12px; border: 1px solid #1a73e8; border-radius: 20px; background: white; color: #1a73e8; font-size: 13px; cursor: pointer; }
        .nominal-shortcuts button:hover { background: #e8f0fe; }

        .btn-submit { width: 100%; padding: 14px; background: #1a73e8; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 8px; }
        .btn-submit:hover { background: #1558b0; }

        .nav-links { display: flex; gap: 10px; margin-top: 16px; justify-content: center; }
        .nav-links a { font-size: 13px; color: #1a73e8; text-decoration: none; }
        .nav-links a:hover { text-decoration: underline; }

        .pin-input-wrapper { position: relative; }
        .pin-input-wrapper input {
            width: 100%;
            padding: 12px 44px 12px 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 20px;
            letter-spacing: 8px;
            outline: none;
            transition: border 0.2s;
        }
        .pin-input-wrapper input:focus { border-color: #1a73e8; }
    </style>
</head>
<body>
<div class="container">

    {{-- Info Rekening --}}
    <div class="account-card">
        <h2>Saldo Tersedia</h2>
        <div class="balance">Rp {{ number_format(auth()->user()->bankAccount->balance, 0, ',', '.') }}</div>
        <div class="account-number">No. Rekening: {{ auth()->user()->bankAccount->account_number }}</div>
    </div>

    {{-- Form Transfer --}}
    <div class="card">
        <h3>Transfer</h3>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert-error">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('transfer') }}">
            @csrf

            <div class="form-group">
                <label>Nomor Rekening Tujuan</label>
                <input type="text" name="account_number" placeholder="Contoh: 8123456789" value="{{ old('account_number') }}">
                @error('account_number')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Nominal Transfer</label>
                <input type="number" name="amount" id="amount" min="10000" step="1000" placeholder="Minimal Rp 10.000" value="{{ old('amount') }}">
                <div class="nominal-shortcuts">
                    <button type="button" onclick="setAmount(50000)">Rp 50.000</button>
                    <button type="button" onclick="setAmount(100000)">Rp 100.000</button>
                    <button type="button" onclick="setAmount(250000)">Rp 250.000</button>
                    <button type="button" onclick="setAmount(500000)">Rp 500.000</button>
                    <button type="button" onclick="setAmount(1000000)">Rp 1.000.000</button>
                </div>
                @error('amount')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Catatan (opsional)</label>
                <input type="text" name="note" placeholder="Contoh: Bayar utang" value="{{ old('note') }}">
            </div>

            <div class="form-group">
            <label>PIN Transaksi</label>
            <div class="pin-input-wrapper">
                <input type="password" name="pin" maxlength="6" inputmode="numeric" placeholder="••••••">
            </div>
            @error('pin')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

            <button type="submit" class="btn-submit">Transfer Sekarang</button>
        </form>

        <div class="nav-links">
            <a href="{{ url('/history') }}">Riwayat Transaksi</a>
            <a href="{{ url('/topup') }}">Top-Up</a>
            <a href="{{ url('/withdraw') }}">Tarik Tunai</a>
        </div>
    </div>

</div>
<script>
    function setAmount(val) {
        document.getElementById('amount').value = val;
    }
</script>
</body>
</html>
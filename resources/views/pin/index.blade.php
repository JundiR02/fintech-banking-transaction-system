<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PIN Transaksi</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 30px 20px; color: #333; }
        .container { max-width: 480px; margin: 0 auto; }

        .account-card { background: #1a73e8; color: white; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .account-card h2 { font-size: 14px; opacity: 0.85; margin-bottom: 6px; }
        .account-card .balance { font-size: 32px; font-weight: bold; margin-bottom: 12px; }
        .account-card .account-number { font-size: 13px; opacity: 0.8; }

        .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card h3 { font-size: 18px; font-weight: bold; margin-bottom: 6px; color: #333; }
        .card p { font-size: 13px; color: #888; margin-bottom: 20px; }

        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }
        .alert-error { background: #fce4ec; color: #c62828; border: 1px solid #ef9a9a; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }

        .pin-status { display: flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; }
        .pin-status.set { background: #e8f5e9; color: #2e7d32; }
        .pin-status.not-set { background: #fff3e0; color: #e65100; }
        .pin-status .dot { width: 10px; height: 10px; border-radius: 50%; }
        .pin-status.set .dot { background: #2e7d32; }
        .pin-status.not-set .dot { background: #e65100; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 6px; }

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
        .toggle-pin {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
            font-size: 13px;
        }
        .form-error { color: #c62828; font-size: 12px; margin-top: 4px; }

        .btn-submit { width: 100%; padding: 14px; background: #1a73e8; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 8px; }
        .btn-submit:hover { background: #1558b0; }
        .btn-danger { background: #e53935; }
        .btn-danger:hover { background: #b71c1c; }

        .divider { border: none; border-top: 1px solid #eee; margin: 4px 0 20px; }

        .nav-links { display: flex; gap: 10px; margin-top: 16px; justify-content: center; }
        .nav-links a { font-size: 13px; color: #1a73e8; text-decoration: none; }
        .nav-links a:hover { text-decoration: underline; }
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

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif

    {{-- Status PIN --}}
    @if(auth()->user()->hasTransactionPin())
        <div class="pin-status set">
            <div class="dot"></div>
            PIN transaksi sudah aktif
        </div>
    @else
        <div class="pin-status not-set">
            <div class="dot"></div>
            PIN transaksi belum diset — buat PIN sekarang untuk bisa transfer & tarik tunai
        </div>
    @endif

    {{-- Form Buat PIN (tampil jika belum punya PIN) --}}
    @if(!auth()->user()->hasTransactionPin())
    <div class="card">
        <h3>Buat PIN Transaksi</h3>
        <p>PIN terdiri dari 6 digit angka. Jangan bagikan PIN kepada siapapun.</p>
        <hr class="divider">

        <form method="POST" action="{{ route('pin.store') }}">
            @csrf

            <div class="form-group">
                <label>PIN Baru</label>
                <div class="pin-input-wrapper">
                    <input type="password" name="pin" id="pin" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="••••••">
                    <button type="button" class="toggle-pin" onclick="togglePin('pin')">Lihat</button>
                </div>
                @error('pin')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Konfirmasi PIN</label>
                <div class="pin-input-wrapper">
                    <input type="password" name="pin_confirmation" id="pin_confirmation" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="••••••">
                    <button type="button" class="toggle-pin" onclick="togglePin('pin_confirmation')">Lihat</button>
                </div>
                @error('pin_confirmation')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn-submit">Simpan PIN</button>
        </form>
    </div>
    @endif

    {{-- Form Ubah PIN (tampil jika sudah punya PIN) --}}
    @if(auth()->user()->hasTransactionPin())
    <div class="card">
        <h3>Ubah PIN Transaksi</h3>
        <p>Masukkan PIN lama untuk verifikasi, lalu buat PIN baru.</p>
        <hr class="divider">

        <form method="POST" action="{{ route('pin.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label>PIN Lama</label>
                <div class="pin-input-wrapper">
                    <input type="password" name="old_pin" id="old_pin" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="••••••">
                    <button type="button" class="toggle-pin" onclick="togglePin('old_pin')">Lihat</button>
                </div>
                @error('old_pin')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>PIN Baru</label>
                <div class="pin-input-wrapper">
                    <input type="password" name="pin" id="pin_new" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="••••••">
                    <button type="button" class="toggle-pin" onclick="togglePin('pin_new')">Lihat</button>
                </div>
                @error('pin')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Konfirmasi PIN Baru</label>
                <div class="pin-input-wrapper">
                    <input type="password" name="pin_confirmation" id="pin_conf_new" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="••••••">
                    <button type="button" class="toggle-pin" onclick="togglePin('pin_conf_new')">Lihat</button>
                </div>
            </div>

            <button type="submit" class="btn-submit btn-danger">Ubah PIN</button>
        </form>
    </div>
    @endif

    <div class="nav-links">
        <a href="{{ url('/history') }}">Riwayat Transaksi</a>
        <a href="{{ url('/topup') }}">Top-Up</a>
        <a href="{{ url('/transfer') }}">Transfer</a>
        <a href="{{ url('/withdraw') }}">Tarik Tunai</a>
    </div>

</div>
<script>
    function togglePin(id) {
        const input = document.getElementById(id);
        const btn = input.nextElementSibling;
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = 'Sembunyikan';
        } else {
            input.type = 'password';
            btn.textContent = 'Lihat';
        }
    }

    // Hanya izinkan angka di input PIN
    document.querySelectorAll('input[inputmode="numeric"]').forEach(input => {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
</script>
</body>
</html>
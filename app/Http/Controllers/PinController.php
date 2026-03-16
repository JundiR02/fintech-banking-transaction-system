<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PinController extends Controller
{
    // Form set/ubah PIN
    public function index()
    {
        return view('pin.index');
    }

    // Simpan PIN baru
    public function store(Request $request)
    {
        $request->validate([
            'pin'              => 'required|digits:6|confirmed',
            'pin_confirmation' => 'required|digits:6',
        ]);

        auth()->user()->update([
            'transaction_pin' => Hash::make($request->pin),
        ]);

        return redirect()->route('pin.index')
            ->with('success', 'PIN transaksi berhasil disimpan!');
    }

    // Ubah PIN (wajib verifikasi PIN lama)
    public function update(Request $request)
    {
        $request->validate([
            'old_pin' => 'required|digits:6',
            'pin'              => 'required|digits:6|confirmed',
            'pin_confirmation' => 'required|digits:6',
        ]);

        $user = auth()->user();

        if (!$user->verifyTransactionPin($request->old_pin)) {
            return back()->with('error', 'PIN lama tidak sesuai.');
        }

        $user->update([
            'transaction_pin' => Hash::make($request->pin),
        ]);

        return back()->with('success', 'PIN berhasil diubah!');
    }
}

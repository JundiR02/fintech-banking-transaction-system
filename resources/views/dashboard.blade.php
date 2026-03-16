@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    {{-- PIN Warning --}}
    @if(!auth()->user()->hasTransactionPin())
    <div class="mb-6 bg-orange-50 border border-orange-200 rounded-xl px-4 py-3 flex justify-between items-center">
        <span class="text-sm text-orange-700">⚠️ PIN transaksi belum diset! Kamu belum bisa transfer & tarik tunai.</span>
        <a href="{{ url('/pin') }}" class="text-sm font-bold text-orange-600 border border-orange-400 px-3 py-1 rounded-full hover:bg-orange-100 transition">
            Buat PIN
        </a>
    </div>
    @endif

    {{-- Account Card --}}
    <div class="relative bg-gradient-to-br from-blue-600 to-blue-900 rounded-2xl p-6 mb-6 text-white overflow-hidden">
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full"></div>
        <div class="absolute -bottom-8 -right-4 w-24 h-24 bg-white/5 rounded-full"></div>

        <p class="text-blue-200 text-sm mb-1">Saldo Tersedia</p>
        <p class="text-4xl font-bold mb-4">Rp {{ number_format($account->balance, 0, ',', '.') }}</p>
        <div class="flex justify-between items-end">
            <div>
                <p class="text-blue-200 text-xs">No. Rekening</p>
                <p class="font-mono text-sm tracking-widest">{{ $account->account_number }}</p>
            </div>
            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="grid grid-cols-4 gap-4 mb-6">
        <a href="{{ url('/topup') }}" class="bg-white rounded-2xl p-4 text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all">
            <div class="text-2xl mb-2">💰</div>
            <p class="text-xs font-semibold text-gray-600">Top-Up</p>
        </a>
        <a href="{{ url('/transfer') }}" class="bg-white rounded-2xl p-4 text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all">
            <div class="text-2xl mb-2">↗️</div>
            <p class="text-xs font-semibold text-gray-600">Transfer</p>
        </a>
        <a href="{{ url('/withdraw') }}" class="bg-white rounded-2xl p-4 text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all">
            <div class="text-2xl mb-2">🏧</div>
            <p class="text-xs font-semibold text-gray-600">Tarik Tunai</p>
        </a>
        <a href="{{ url('/history') }}" class="bg-white rounded-2xl p-4 text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all">
            <div class="text-2xl mb-2">📋</div>
            <p class="text-xs font-semibold text-gray-600">Riwayat</p>
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Uang Masuk</p>
            <p class="text-xl font-bold text-green-600">Rp {{ number_format($totalIn, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-400 mt-1">Bulan ini</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Uang Keluar</p>
            <p class="text-xl font-bold text-red-500">Rp {{ number_format($totalOut, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-400 mt-1">Bulan ini</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Total Transaksi</p>
            <p class="text-xl font-bold text-blue-600">{{ $totalTransactions }}x</p>
            <p class="text-xs text-gray-400 mt-1">Bulan ini</p>
        </div>
    </div>

    {{-- Recent Transactions --}}
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-gray-800">Transaksi Terakhir</h3>
            <a href="{{ url('/history') }}" class="text-sm text-blue-600 hover:underline">Lihat semua →</a>
        </div>

        @if($recentTransactions->isEmpty())
            <p class="text-center text-gray-400 py-8">Belum ada transaksi.</p>
        @else
            <div class="divide-y divide-gray-50">
                @foreach($recentTransactions as $trx)
                <div class="flex items-center gap-4 py-3">

                    {{-- Icon --}}
                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-lg flex-shrink-0
                        {{ in_array($trx->type, ['topup', 'transfer_in']) ? 'bg-green-50' : 'bg-red-50' }}">
                        @switch($trx->type)
                            @case('topup') 💰 @break
                            @case('transfer_in') ↙️ @break
                            @case('transfer_out') ↗️ @break
                            @case('withdrawal') 🏧 @break
                        @endswitch
                    </div>

                    {{-- Info --}}
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-700">
                            @switch($trx->type)
                                @case('topup') Top-Up Saldo @break
                                @case('transfer_in') Transfer Masuk @break
                                @case('transfer_out') Transfer Keluar @break
                                @case('withdrawal') Tarik Tunai @break
                            @endswitch
                        </p>
                        <p class="text-xs text-gray-400">
                            {{ $trx->created_at->format('d M Y, H:i') }}
                            @if($trx->relatedAccount)
                                &bull;
                                @if($trx->type === 'transfer_in') Dari @else Ke @endif
                                {{ $trx->relatedAccount->user->name ?? '-' }}
                            @endif
                        </p>
                    </div>

                    {{-- Amount --}}
                    <div class="text-right">
                        <p class="text-sm font-bold {{ in_array($trx->type, ['topup', 'transfer_in']) ? 'text-green-600' : 'text-red-500' }}">
                            {{ in_array($trx->type, ['topup', 'transfer_in']) ? '+' : '-' }}
                            Rp {{ number_format($trx->amount, 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-gray-400">Rp {{ number_format($trx->balance_after, 0, ',', '.') }}</p>
                    </div>

                </div>
                @endforeach
            </div>
        @endif
    </div>

@endsection
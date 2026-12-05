@extends('layouts.app')
@section('title', 'Cek Sistem')

@section('header')
    <div>
        <h1 class="page-title">Cek Sistem</h1>
        <p class="mt-0.5 text-slate-500">Diagnosis server untuk hosting tanpa terminal. Kirim tangkapan layar halaman ini ke pengembang bila ada masalah.</p>
    </div>
    <a href="{{ route('system.index', ['tes' => 1]) }}" class="btn btn-primary">Jalankan tes Excel &amp; PDF</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <section class="card card-pad">
        <h2 class="mb-3 font-bold">PHP yang dipakai website</h2>
        <dl class="grid grid-cols-[10rem_1fr] gap-x-3 gap-y-1.5 text-sm">
            <dt class="text-slate-500">Versi</dt><dd class="font-semibold">{{ $php }} ({{ $sapi }})</dd>
            <dt class="text-slate-500">Batas memori</dt><dd>{{ $memory }}</dd>
            <dt class="text-slate-500">Maks. upload</dt><dd>{{ $uploadMax }}</dd>
            <dt class="text-slate-500">Folder sementara</dt><dd class="break-all font-mono text-xs">{{ $sysTemp }}</dd>
            <dt class="text-slate-500">open_basedir</dt><dd class="break-all font-mono text-xs">{{ $openBasedir }}</dd>
        </dl>
        <h3 class="mt-5 mb-2 text-sm font-bold">Ekstensi PHP</h3>
        <div class="flex flex-wrap gap-1.5">
            @foreach($ext as $e)
                <span class="badge {{ $e['ok'] ? 'badge-green' : 'badge-red' }}">{{ $e['ok'] ? '✓' : '✗' }} {{ $e['name'] }}</span>
            @endforeach
        </div>
        @if($ext->where('ok', false)->isNotEmpty())
            <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800">Ekstensi bertanda ✗ belum aktif. Aktifkan di cPanel › <b>Select PHP Version</b> › tab <b>Extensions</b> (atau minta ke penyedia hosting), lalu muat ulang halaman ini.</p>
        @endif
    </section>

    <section class="card card-pad">
        <h2 class="mb-3 font-bold">Folder yang harus bisa ditulis</h2>
        <ul class="space-y-1 text-sm">
            @foreach($dirs as $d)
                <li class="flex items-start gap-2"><span class="{{ $d['ok'] ? 'text-green-600' : 'text-k-red' }} font-bold">{{ $d['ok'] ? '✓' : '✗' }}</span><span class="break-all font-mono text-xs">{{ $d['path'] }}</span></li>
            @endforeach
        </ul>
        @if($dirs->where('ok', false)->isNotEmpty())
            <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800">Ubah permission folder bertanda ✗ menjadi <b>775</b> lewat File Manager.</p>
        @endif
    </section>

    @if($tests)
    <section class="card card-pad lg:col-span-2">
        <h2 class="mb-3 font-bold">Hasil tes</h2>
        <div class="space-y-2">
            @foreach($tests as $name => $t)
                <div class="rounded-lg border p-3 text-sm {{ $t['ok'] ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50' }}">
                    <b>{{ $t['ok'] ? '✓' : '✗' }} {{ $name }}</b> — {{ $t['message'] }}
                    @isset($t['where'])<div class="mt-1 font-mono text-xs text-slate-600">{{ $t['where'] }}</div>@endisset
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <section class="card card-pad lg:col-span-2">
        <h2 class="mb-1 font-bold">Error terbaru di log</h2>
        <p class="mb-3 text-xs text-slate-500">Dari storage/logs. Kosong berarti belum ada error tercatat.</p>
        @forelse($log as $l)
            <div class="border-t border-line py-2 text-xs">
                <span class="font-mono text-slate-500">{{ $l['time'] }}</span> <span class="badge badge-red">{{ $l['level'] }}</span>
                <div class="mt-1 font-mono break-all">{{ $l['message'] }}</div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Tidak ada error.</p>
        @endforelse
    </section>
</div>
@endsection

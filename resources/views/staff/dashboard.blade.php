@extends('layouts.app')
@section('title', 'Dasbor')

@section('header')
    <div>
        <h1 class="page-title">Dasbor</h1>
        <p class="mt-0.5 text-slate-500">Selamat datang kembali, {{ auth()->user()->name }}.</p>
    </div>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('packages.create') }}" class="btn btn-primary px-4 py-2">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Buat paket</a>
    @else
        <a href="{{ route('questions.create') }}" class="btn btn-primary px-4 py-2">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Tulis soal</a>
    @endif
@endsection

@section('content')
@php($S = \App\Services\Scoring::class)
<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    @foreach([
        ['Siswa aktif', number_format($stats['siswa'], 0, ',', '.'), 'users', 'bg-brand-50 text-brand-600', route('students.index')],
        ['Soal di bank', number_format($stats['soal'], 0, ',', '.'), 'file', 'bg-cyan-50 text-cyan-600', route('questions.index')],
        ['Sesi selesai bulan ini', number_format($stats['sesi_bulan'], 0, ',', '.'), 'check', 'bg-sky-100 text-sky-700', route('packages.index')],
        ['Rata-rata nilai bulan ini', $stats['rata_bulan'] !== null ? $S::fmt($stats['rata_bulan']) : '—', 'chart', 'bg-indigo-50 text-indigo-600', route('packages.index')],
    ] as [$label, $value, $icon, $chip, $href])
        <a href="{{ $href }}" class="card block p-4 transition hover:border-brand-200 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="text-[13px] text-slate-600 sm:text-sm">{{ $label }}</div>
                <span class="stat-chip flex-none {{ $chip }}">@include('partials.icon', ['name' => $icon])</span>
            </div>
            <div class="mt-3 text-xl leading-none font-extrabold tabular-nums sm:text-2xl">{{ $value }}</div>
        </a>
    @endforeach
</div>

<section class="card mb-6 overflow-hidden">
    <div class="flex items-start justify-between gap-3 px-5 py-4">
        <div>
            <h2 class="text-base font-bold">Sesi terbaru</h2>
            <p class="text-sm text-slate-500">Yang baru saja dikumpulkan siswa</p>
        </div>
        <a href="{{ route('packages.index') }}" class="text-sm font-semibold whitespace-nowrap text-brand-700 hover:text-brand-800">Lihat semua</a>
    </div>
    <div class="table-wrap">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead>
                <tr class="border-y border-line text-sm text-slate-500">
                    <th class="px-5 py-3 font-medium">Siswa</th>
                    <th class="px-5 py-3 font-medium">Paket</th>
                    <th class="px-5 py-3 font-medium">Kategori</th>
                    <th class="px-5 py-3 text-right font-medium">Nilai</th>
                </tr>
            </thead>
            <tbody>
            @forelse($recent as $a)
                @php($c = $S::category($a->score))
                <tr class="border-b border-line/70 last:border-0 hover:bg-brand-50/50">
                    <td class="px-5 py-3"><a href="{{ route('reports.attempt', $a) }}" class="font-semibold hover:text-brand-700">{{ $a->user->name }}</a></td>
                    <td class="px-5 py-3 text-slate-600">{{ $a->package->title }} <span class="text-xs text-slate-400">· {{ $a->submitted_at->diffForHumans() }}</span></td>
                    <td class="px-5 py-3"><span class="badge cat-{{ $c['key'] }} px-2 py-0.5 text-xs">{{ $c['label'] }}</span></td>
                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ $S::fmt($a->score) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada sesi yang dikumpulkan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card overflow-hidden">
    <div class="flex items-start justify-between gap-3 px-5 py-4">
        <div>
            <h2 class="text-base font-bold">Paket terbaru</h2>
            <p class="text-sm text-slate-500">Jadwal dan jumlah peserta yang sudah selesai</p>
        </div>
        <a href="{{ route('packages.index') }}" class="text-sm font-semibold whitespace-nowrap text-brand-700 hover:text-brand-800">Lihat semua</a>
    </div>
    <div class="table-wrap">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead>
                <tr class="border-y border-line text-sm text-slate-500">
                    <th class="px-5 py-3 font-medium">Paket</th>
                    <th class="px-5 py-3 font-medium">Jenis</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Selesai</th>
                </tr>
            </thead>
            <tbody>
            @forelse($packages as $p)
                @php($ws = $p->windowState())
                <tr class="border-b border-line/70 last:border-0 hover:bg-brand-50/50">
                    <td class="px-5 py-3">
                        <a href="{{ route('reports.package', $p) }}" class="font-semibold hover:text-brand-700">{{ $p->title }}</a>
                        <div class="text-xs text-slate-500">{{ $p->jenjang }} · {{ $p->subject->name }}</div>
                    </td>
                    <td class="px-5 py-3"><span class="badge {{ $p->isTryout() ? 'badge-purple' : 'badge-green' }} px-2 py-0.5 text-xs">{{ $p->modeLabel() }}</span></td>
                    <td class="px-5 py-3">
                        @if(! $p->is_published)<span class="badge badge-gray px-2 py-0.5 text-xs">Draf</span>
                        @else<span class="badge {{ ['open' => 'badge-green', 'upcoming' => 'badge-yellow', 'closed' => 'badge-gray'][$ws] }} px-2 py-0.5 text-xs">{{ ['open' => 'Dibuka', 'upcoming' => 'Belum dibuka', 'closed' => 'Ditutup'][$ws] }}</span>@endif
                    </td>
                    <td class="px-5 py-3 text-right tabular-nums"><b>{{ $p->submitted_count }}</b><span class="text-slate-500"> / {{ $p->students_count }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada paket.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

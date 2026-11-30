@extends('layouts.app')
@section('title', 'Hasil · '.$package->title)

@section('content')
@php($S = \App\Services\Scoring::class)
<a href="{{ route('packages.index') }}" class="text-sm font-semibold text-brand-700">← Paket</a>
<div class="mt-2 mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">{{ $package->title }}</h1>
        <p class="text-sm text-slate-500">{{ $package->modeLabel() }} · {{ $package->jenjang }} · {{ $package->subject->name }} · {{ $package->questions_count }} soal
            @unless($package->isTryout()) · nilai terbaik tiap siswa @endunless</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($package->isTryout())
            <form method="post" action="{{ route('packages.explanation', $package) }}">@csrf
                <button class="btn {{ $package->explanation_released ? 'btn-secondary' : 'btn-primary' }}">{{ $package->explanation_released ? 'Tutup pembahasan' : 'Buka pembahasan untuk siswa' }}</button>
            </form>
        @endif
        <a href="{{ route('reports.items', $package) }}" class="btn btn-secondary">Analisis butir soal</a>
        <a href="{{ route('reports.export', $package) }}" class="btn btn-secondary">Ekspor Excel</a>
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
    @foreach([['Selesai', $stats['n'].' / '.$package->students_count], ['Rata-rata', $stats['n'] ? $S::fmt($stats['avg']) : '—'], ['Tertinggi', $stats['n'] ? $S::fmt($stats['max']) : '—'], ['Terendah', $stats['n'] ? $S::fmt($stats['min']) : '—'], ['Sedang mengerjakan', $ongoing->count()]] as [$l, $v])
        <div class="card card-pad"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-2xl font-extrabold tabular-nums">{{ $v }}</div></div>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="border-b border-slate-100 px-4 py-3"><h2 class="font-extrabold">Peringkat <span class="text-xs font-normal text-slate-500">(hanya untuk tentor &amp; admin)</span></h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="w-12">#</th><th>Siswa</th><th>Kelas</th><th class="text-center">Benar</th><th>Nilai</th><th>Kategori</th><th></th></tr></thead>
                <tbody>
                @forelse($results as $a)
                    @php($c = $S::category($a->score))
                    <tr>
                        <td class="font-extrabold {{ $a->rank <= 3 ? 'text-k-orange' : 'text-slate-500' }}">{{ $a->rank }}</td>
                        <td><a href="{{ route('students.show', $a->user) }}" class="font-semibold hover:text-brand-700">{{ $a->user->name }}</a></td>
                        <td>{{ $a->user->kelas ?? '—' }}</td>
                        <td class="text-center tabular-nums">{{ $a->correct_count }}/{{ $a->total_questions }}</td>
                        <td class="font-bold tabular-nums">{{ $S::fmt($a->score) }}</td>
                        <td><span class="badge cat-{{ $c['key'] }}">{{ $c['label'] }}</span></td>
                        <td class="text-right whitespace-nowrap"><a href="{{ route('reports.attempt', $a) }}" class="btn btn-ghost btn-sm">Detail</a><a href="{{ route('reports.attempt.pdf', $a) }}" class="btn btn-ghost btn-sm">PDF</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada siswa yang menyelesaikan paket ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-pad">
            <h2 class="mb-3 font-extrabold">Rata-rata per Sub Materi</h2>
            @forelse($averages as $r)
                <div class="mb-3">
                    <div class="flex items-baseline justify-between gap-2 text-sm">
                        <span><span class="text-slate-500">{{ $r['topic'] }} ›</span> <b>{{ $r['subtopic'] }}</b></span>
                        <span class="font-bold tabular-nums">{{ $S::fmt($r['score']) }}</span>
                    </div>
                    <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ ['istimewa' => 'bg-green-500', 'baik' => 'bg-brand-500', 'memadai' => 'bg-k-yellow', 'kurang' => 'bg-k-red'][$r['category']['key']] }}" style="width: {{ $r['score'] }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada data.</p>
            @endforelse
        </div>
        @if($ongoing->count())
            <div class="card card-pad">
                <h2 class="mb-2 font-extrabold">Sedang mengerjakan</h2>
                <ul class="space-y-1 text-sm">
                    @foreach($ongoing as $a)
                        <li class="flex justify-between"><span>{{ $a->user->name }}</span><span class="text-xs text-slate-500">{{ $a->deadline_at ? 'sisa '.max(0, (int) ceil(now()->diffInMinutes($a->deadline_at, false))).' mnt' : 'tanpa timer' }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="card card-pad">
            <h2 class="mb-2 font-extrabold">Belum mengerjakan <span class="text-sm font-normal text-slate-500">({{ $notStarted->count() }})</span></h2>
            @if($notStarted->isEmpty())<p class="text-sm text-slate-500">Semua peserta sudah mulai.</p>@else
            <ul class="max-h-60 space-y-1 overflow-y-auto text-sm">@foreach($notStarted as $s)<li>{{ $s->name }} <span class="text-xs text-slate-500">{{ $s->kelas }}</span></li>@endforeach</ul>
            @endif
        </div>
    </div>
</div>
@endsection

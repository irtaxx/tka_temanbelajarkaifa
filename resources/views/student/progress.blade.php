@extends('layouts.app')
@section('title', $staffView ? 'Siswa · '.$student->name : 'Perkembangan')

@section('content')
@php($S = \App\Services\Scoring::class)
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        @if($staffView)<a href="{{ route('students.index') }}" class="text-sm font-semibold text-brand-700">← Siswa</a>@endif
        <h1 class="page-title mt-1">{{ $staffView ? $student->name : 'Perkembangan belajarku' }}</h1>
        <p class="text-sm text-slate-500">{{ $student->jenjang }}@if($student->kelas) · Kelas {{ $student->kelas }}@endif @if($staffView) · {{ $student->username }}@endif · {{ $attempts->count() }} sesi selesai</p>
    </div>
    @if($staffView)
        <form method="post" action="{{ route('students.reset', $student) }}" onsubmit="return confirm('Reset password {{ addslashes($student->name) }}? Password baru akan ditampilkan sekali.')">
            @csrf<button class="btn btn-secondary">Reset password</button>
        </form>
    @endif
</div>

@if($attempts->isEmpty())
    <div class="card card-pad text-center text-slate-500">Belum ada latihan atau try out yang selesai.</div>
@else
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach($subjects as $subjectName => $rows)
            <section class="card card-pad">
                <h2 class="mb-3 font-extrabold">{{ $subjectName }}</h2>
                @php($t = $trend[$subjectName] ?? collect())
                @if($t->count() >= 1)
                    <div class="mb-1 text-xs font-bold tracking-wide text-slate-500 uppercase">Tren nilai Try Out</div>
                    <div class="relative h-48"><canvas data-trend='@json($t->values())'></canvas></div>
                @endif
                <div class="mt-4 mb-1 text-xs font-bold tracking-wide text-slate-500 uppercase">Kekuatan &amp; kelemahan per Sub Materi <span class="normal-case">(gabungan semua sesi)</span></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Sub Materi</th><th class="text-center">Benar</th><th>Nilai</th><th>Kategori</th></tr></thead>
                        <tbody>
                        @foreach($rows->sortByDesc('score') as $r)
                            <tr>
                                <td><span class="text-slate-500">{{ $r['topic'] }} ›</span> <b>{{ $r['subtopic'] }}</b></td>
                                <td class="text-center tabular-nums">{{ $r['correct'] }}/{{ $r['total'] }}</td>
                                <td class="font-bold tabular-nums">{{ $S::fmt($r['score']) }}</td>
                                <td><span class="badge cat-{{ $r['category']['key'] }}">{{ $r['category']['label'] }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @php($weak = $rows->filter(fn ($r) => in_array($r['category']['key'], ['kurang', 'memadai'])))
                @if($weak->isNotEmpty())
                    <p class="mt-3 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-900"><b>Perlu diperkuat:</b> {{ $weak->pluck('subtopic')->implode(', ') }}.</p>
                @endif
            </section>
        @endforeach
    </div>

    <section class="card mt-6">
        <div class="border-b border-slate-100 px-4 py-3"><h2 class="font-extrabold">Riwayat sesi</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Paket</th><th>Jenis</th><th class="text-center">Benar</th><th>Nilai</th><th>Kategori</th><th></th></tr></thead>
                <tbody>
                @foreach($attempts->sortByDesc('submitted_at') as $a)
                    @php($c = $S::category($a->score))
                    <tr>
                        <td class="whitespace-nowrap">{{ $a->submitted_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="font-semibold">{{ $a->package->title }}</td>
                        <td><span class="badge {{ $a->package->isTryout() ? 'badge-purple' : 'badge-green' }}">{{ $a->package->modeLabel() }}</span></td>
                        <td class="text-center tabular-nums">{{ $a->correct_count }}/{{ $a->total_questions }}</td>
                        <td class="font-bold tabular-nums">{{ $S::fmt($a->score) }}</td>
                        <td><span class="badge cat-{{ $c['key'] }}">{{ $c['label'] }}</span></td>
                        <td class="text-right"><a href="{{ $staffView ? route('reports.attempt', $a) : route('exam.result', $a) }}" class="btn btn-ghost btn-sm">Detail</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script type="module">
const Chart = await window.loadChart();
document.querySelectorAll('canvas[data-trend]').forEach((el) => {
    const data = JSON.parse(el.dataset.trend);
    new Chart(el, {
        type: 'line',
        data: {
            labels: data.map(d => d.date),
            datasets: [{
                label: 'Nilai', data: data.map(d => d.score), borderColor: '#00a3e0', backgroundColor: 'rgba(0,163,224,.12)',
                fill: true, tension: .3, pointRadius: 5, pointBackgroundColor: '#00a3e0',
            }],
        },
        options: {
            maintainAspectRatio: false,
            scales: { y: { min: 0, max: 100, ticks: { stepSize: 25 } } },
            plugins: { legend: { display: false }, tooltip: { callbacks: { title: (i) => data[i[0].dataIndex].label } } },
        },
    });
});
</script>
@endpush

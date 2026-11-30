@extends('layouts.app')
@section('title', 'Analisis butir · '.$package->title)

@section('content')
<a href="{{ route('reports.package', $package) }}" class="text-sm font-semibold text-brand-700">← Hasil paket</a>
<div class="mt-2 mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Analisis butir soal</h1>
        <p class="text-sm text-slate-500">{{ $package->title }} · berdasarkan {{ $results->count() }} siswa yang selesai</p>
    </div>
    <a href="{{ route('reports.export', $package) }}" class="btn btn-secondary">Ekspor Excel</a>
</div>

<div class="card card-pad mb-4 grid gap-3 text-sm sm:grid-cols-2">
    <div><b>Tingkat kesukaran (p)</b> = proporsi siswa yang menjawab benar. p &gt; 0,70 Mudah · 0,30–0,70 Sedang · &lt; 0,30 Sukar.</div>
    <div><b>Daya pembeda (D)</b> = p kelompok atas 27% − p kelompok bawah 27%. ≥ 0,40 Sangat baik · 0,30–0,39 Baik · 0,20–0,29 Cukup · &lt; 0,20 Perlu revisi. Butuh minimal 4 siswa.</div>
</div>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th class="w-10">No</th><th>Soal</th><th>Benar</th><th>Kesukaran (p)</th><th>Daya pembeda (D)</th><th>Sebaran jawaban</th></tr></thead>
        <tbody>
        @foreach($items as $i => $it)
            @php($q = $it['question'])
            <tr>
                <td class="font-bold">{{ $i + 1 }}</td>
                <td class="min-w-64">
                    <a href="{{ route('questions.show', $q) }}" class="text-sm hover:text-brand-700" data-math>{{ $q->plainExcerpt(100) }}</a>
                    <div class="mt-1 text-xs text-slate-500">{{ $q->typeLabel() }} · {{ $q->subtopic->name }}</div>
                </td>
                <td class="tabular-nums whitespace-nowrap">{{ $it['correct'] }} / {{ $results->count() }}</td>
                <td class="whitespace-nowrap">
                    <b class="tabular-nums">{{ $it['p'] === null ? '—' : number_format($it['p'], 2, ',', '') }}</b>
                    <span class="badge {{ ['Mudah' => 'badge-green', 'Sedang' => 'badge-blue', 'Sukar' => 'badge-red'][$it['p_label']] ?? 'badge-gray' }}">{{ $it['p_label'] }}</span>
                </td>
                <td class="whitespace-nowrap">
                    <b class="tabular-nums">{{ $it['d'] === null ? '—' : number_format($it['d'], 2, ',', '') }}</b>
                    <span class="badge {{ ['Sangat baik' => 'badge-green', 'Baik' => 'badge-blue', 'Cukup' => 'badge-yellow', 'Perlu revisi' => 'badge-red'][$it['d_label']] ?? 'badge-gray' }}">{{ $it['d_label'] }}</span>
                </td>
                <td class="text-xs">
                    @if($it['dist'])
                        <div class="flex flex-wrap gap-1">
                            @foreach($it['dist'] as $d)
                                <span class="rounded px-1.5 py-0.5 font-mono {{ $d['key'] ? 'bg-green-100 font-bold text-green-800' : 'bg-slate-100' }}">{{ $d['label'] }}:{{ $d['count'] }}</span>
                            @endforeach
                        </div>
                    @else <span class="text-slate-500">PGK Kategori</span> @endif
                    <div class="mt-1 text-slate-500">Kosong: {{ $it['blank'] }}</div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection

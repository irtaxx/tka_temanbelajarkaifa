<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rapor {{ $attempt->user->name }}</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2430; }
    .bar { height: 5px; background: #00a3e0; margin: 8px 0 14px; }
    h1 { font-size: 17px; margin: 0; color: #006b98; }
    h2 { font-size: 13px; margin: 18px 0 6px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #cdeffc; text-align: left; padding: 6px; font-size: 10px; text-transform: uppercase; }
    td { padding: 6px; border-bottom: 1px solid #e2e8f0; }
    .right { text-align: right; } .center { text-align: center; }
    .score { font-size: 34px; font-weight: bold; color: #006b98; }
    .chip { display: inline-block; padding: 2px 8px; border-radius: 10px; font-weight: bold; font-size: 10px; }
    .istimewa { background: #dcfce7; color: #166534; } .baik { background: #cdeffc; color: #0a5778; }
    .memadai { background: #fef9c3; color: #713f12; } .kurang { background: #fee2e2; color: #991b1b; }
    .note { margin-top: 16px; padding: 10px; background: #e8f8fe; border: 1px solid #9fdff8; font-size: 10px; line-height: 1.5; }
    .meta td { border: 0; padding: 2px 0; }
    .rainbow td { height: 4px; padding: 0; border: 0; }
</style>
</head>
<body>
<table><tr>
    <td style="border:0; width:60%">
        <h1>Rapor Capaian Try Out TKA</h1>
        <div class="muted">Teman Belajar Kaifa · Program Intensif TKA SD &amp; SMP</div>
    </td>
    <td style="border:0" class="right">@if($logo)<img src="{{ $logo }}" style="height:46px">@endif</td>
</tr></table>
<table class="rainbow"><tr>
    @foreach(['#e5262a','#f28c28','#ffd600','#00a651','#00a3e0','#2e3192','#92278f','#ec008c'] as $c)<td style="background: {{ $c }}"></td>@endforeach
</tr></table>

<table style="margin-top:12px">
<tr>
    <td style="border:0; width:62%; vertical-align:top">
        <table class="meta">
            <tr><td class="muted" style="width:110px">Nama</td><td><b>{{ $attempt->user->name }}</b></td></tr>
            <tr><td class="muted">Jenjang / Kelas</td><td>{{ $attempt->user->jenjang }} {{ $attempt->user->kelas ? '· '.$attempt->user->kelas : '' }}</td></tr>
            <tr><td class="muted">Sekolah</td><td>{{ $attempt->user->sekolah ?? '—' }}</td></tr>
            <tr><td class="muted">Paket</td><td>{{ $package->title }} ({{ $package->modeLabel() }})</td></tr>
            <tr><td class="muted">Mata uji</td><td>{{ $package->subject->name }}</td></tr>
            <tr><td class="muted">Tanggal</td><td>{{ $attempt->submitted_at?->translatedFormat('d F Y, H:i') }}</td></tr>
        </table>
    </td>
    <td style="border:0; vertical-align:top" class="center">
        <div class="muted">Nilai</div>
        <div class="score">{{ \App\Services\Scoring::fmt($attempt->score) }}</div>
        <span class="chip {{ $category['key'] }}">{{ $category['label'] }}</span>
        <div class="muted" style="margin-top:6px">{{ $attempt->correct_count }} benar dari {{ $attempt->total_questions }} soal</div>
    </td>
</tr>
</table>

<h2>Capaian per Sub Materi</h2>
<table>
    <thead><tr><th>Materi</th><th>Sub Materi</th><th class="center">Benar</th><th class="right">Nilai</th><th>Kategori</th></tr></thead>
    <tbody>
    @foreach($breakdown as $b)
        <tr>
            <td class="muted">{{ $b['topic'] }}</td>
            <td><b>{{ $b['subtopic'] }}</b></td>
            <td class="center">{{ $b['correct'] }}/{{ $b['total'] }}</td>
            <td class="right"><b>{{ \App\Services\Scoring::fmt($b['score']) }}</b></td>
            <td><span class="chip {{ $b['category']['key'] }}">{{ $b['category']['label'] }}</span></td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="muted" style="margin-top:6px">Kategori: Istimewa ≥ 85 · Baik 70–84,99 · Memadai 55–69,99 · Kurang &lt; 55</p>

<div class="note"><b>Catatan metode penilaian.</b> {{ \App\Services\Scoring::IRT_NOTE }}</div>
<p class="muted" style="margin-top:18px; font-size:9px">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</p>
</body>
</html>

@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
<div class="mb-6 overflow-hidden rounded-2xl bg-brand-500 text-white">
    <div class="relative p-5 sm:p-6">
        <div class="absolute -top-10 -right-10 h-40 w-40 rounded-full bg-brand-400"></div>
        <div class="relative">
            <div class="text-sm font-semibold text-brand-100">Halo,</div>
            <h1 class="text-2xl font-extrabold">{{ $user->name }}</h1>
            <p class="mt-1 text-sm text-brand-50">Siswa {{ $user->jenjang }}@if($user->kelas) · Kelas {{ $user->kelas }}@endif. Kerjakan paket di bawah sesuai jadwal dari bimbel.</p>
        </div>
    </div>
    <div class="rainbow-bar"></div>
</div>

<h2 class="mb-3 text-lg font-extrabold">Paket saya</h2>
@if($cards->isEmpty())
    <div class="card card-pad text-center text-slate-500">Belum ada paket untukmu. Paket akan muncul di sini setelah admin bimbel mendaftarkanmu.</div>
@endif
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
@foreach($cards as $c)
    @php($p = $c['package'])
    <article class="card flex flex-col">
        <div class="h-1.5 rounded-t-xl {{ $p->subject->code === 'MAT' ? 'bg-k-orange' : 'bg-k-green' }}"></div>
        <div class="flex flex-1 flex-col p-4">
            <div class="mb-2 flex flex-wrap gap-1">
                <span class="badge {{ $p->isTryout() ? 'badge-purple' : 'badge-green' }}">{{ $p->modeLabel() }}</span>
                <span class="badge badge-gray">{{ $p->subject->name }}</span>
            </div>
            <h3 class="font-extrabold">{{ $p->title }}</h3>
            <div class="mt-1 text-xs text-slate-500">
                {{ $p->questions_count }} soal · {{ $p->hasTimer() ? $p->duration_minutes.' menit' : 'tanpa batas waktu' }}
                @if($p->ends_at)<br>Ditutup {{ $p->ends_at->translatedFormat('l, d M Y H:i') }}@endif
                @if($c['state'] === 'upcoming')<br>Dibuka {{ $p->starts_at->translatedFormat('l, d M Y H:i') }}@endif
            </div>
            @if($c['last'])
                @php($cat = \App\Services\Scoring::category($c['best']->score))
                <div class="mt-3 flex items-center gap-2 rounded-lg bg-slate-50 p-2 text-sm">
                    <span class="text-2xl font-extrabold tabular-nums">{{ \App\Services\Scoring::fmt($c['best']->score) }}</span>
                    <span class="badge cat-{{ $cat['key'] }}">{{ $cat['label'] }}</span>
                    @if(! $p->isTryout())<span class="text-xs text-slate-500">terbaik dari {{ $c['count'] }}×</span>@endif
                </div>
            @endif
            <div class="mt-auto flex flex-wrap gap-2 pt-4">
                @switch($c['state'])
                    @case('ongoing')
                        <a href="{{ route('exam.take', $c['ongoing']) }}" class="btn btn-primary flex-1">Lanjutkan mengerjakan</a>
                        @break
                    @case('done')
                        <a href="{{ route('exam.result', $c['last']) }}" class="btn btn-primary flex-1">Lihat hasil</a>
                        @break
                    @case('upcoming')
                        <span class="btn btn-secondary flex-1 cursor-default">Belum dibuka</span>
                        @break
                    @case('closed')
                        @if($c['last'])<a href="{{ route('exam.result', $c['last']) }}" class="btn btn-secondary flex-1">Lihat hasil</a>@else<span class="btn btn-secondary flex-1 cursor-default">Sudah ditutup</span>@endif
                        @break
                    @default
                        <a href="{{ route('exam.show', $p) }}" class="btn btn-primary flex-1">{{ $c['last'] ? 'Kerjakan lagi' : 'Mulai' }}</a>
                        @if($c['last'])<a href="{{ route('exam.result', $c['last']) }}" class="btn btn-secondary">Hasil</a>@endif
                @endswitch
            </div>
        </div>
    </article>
@endforeach
</div>
@endsection

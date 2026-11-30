@extends('layouts.app')
@section('title', $package->title)

@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('student.home') }}" class="text-sm font-semibold text-brand-700">← Beranda</a>
    <div class="card mt-2 overflow-hidden">
        <div class="bg-brand-500 p-5 text-white">
            <div class="text-sm font-semibold text-brand-100">{{ $package->modeLabel() }} · {{ $package->subject->name }} · {{ $package->jenjang }}</div>
            <h1 class="text-2xl font-extrabold">{{ $package->title }}</h1>
        </div>
        <div class="rainbow-bar"></div>
        <div class="space-y-5 p-5">
            <dl class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg bg-slate-50 p-3"><dt class="text-xs text-slate-500">Jumlah soal</dt><dd class="text-xl font-extrabold">{{ $package->questions_count }}</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="text-xs text-slate-500">Waktu</dt><dd class="text-xl font-extrabold">{{ $package->hasTimer() ? $package->duration_minutes.' mnt' : 'Bebas' }}</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="text-xs text-slate-500">Kesempatan</dt><dd class="text-xl font-extrabold">{{ $package->isTryout() ? '1×' : 'Bebas' }}</dd></div>
            </dl>
            @if($package->description)<p class="text-sm text-slate-700">{{ $package->description }}</p>@endif

            <div>
                <h2 class="mb-1 text-sm font-bold">Sub Materi yang diujikan</h2>
                <ul class="flex flex-wrap gap-1">
                    @foreach($package->subtopics as $st)<li class="badge badge-gray">{{ $st->topic->name }} › {{ $st->name }}</li>@endforeach
                </ul>
            </div>

            <div class="rounded-lg border border-brand-200 bg-brand-50 p-4 text-sm">
                <h2 class="mb-2 font-bold text-brand-800">Petunjuk</h2>
                <ul class="list-disc space-y-1 pl-5 text-slate-700">
                    <li>Bentuk soal: <b>PG</b> (pilih satu), <b>PGK MCMA</b> (pilih lebih dari satu), dan <b>PGK Kategori</b> (tentukan Benar/Salah atau Sesuai/Tidak Sesuai untuk tiap pernyataan).</li>
                    <li>Soal grup menampilkan bacaan di sisi kiri dan pertanyaan di sisi kanan.</li>
                    <li>Jawaban tersimpan otomatis. Jika koneksi terputus, buka lagi halaman ini untuk melanjutkan.</li>
                    @if($package->hasTimer())<li>Waktu tetap berjalan walaupun halaman ditutup. Saat waktu habis, jawaban dikumpulkan otomatis.</li>@endif
                    <li>Gunakan tombol <b>Tandai ragu-ragu</b> untuk soal yang ingin diperiksa lagi.</li>
                </ul>
            </div>

            @if($package->windowState() === 'upcoming')
                <p class="rounded-lg bg-yellow-50 p-3 text-sm font-semibold text-yellow-900">Paket dibuka {{ $package->starts_at->translatedFormat('l, d M Y H:i') }}.</p>
            @elseif($package->windowState() === 'closed' && ! $ongoing)
                <p class="rounded-lg bg-slate-100 p-3 text-sm font-semibold">Paket sudah ditutup.</p>
            @endif

            @if($canStart)
                <form method="post" action="{{ route('exam.start', $package) }}">
                    @csrf
                    <button class="btn btn-primary w-full py-3 text-base">{{ $ongoing ? 'Lanjutkan mengerjakan' : ($attempts->isNotEmpty() ? 'Kerjakan lagi' : 'Mulai sekarang') }}</button>
                </form>
            @elseif($package->isTryout() && $attempts->isNotEmpty())
                <a href="{{ route('exam.result', $attempts->first()) }}" class="btn btn-primary w-full py-3">Try Out sudah dikerjakan · lihat hasil</a>
            @endif

            @if($attempts->where('status', 'submitted')->isNotEmpty())
                <div>
                    <h2 class="mb-2 text-sm font-bold">Riwayat</h2>
                    <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                        @foreach($attempts->where('status', 'submitted') as $a)
                            <li class="flex items-center justify-between px-3 py-2">
                                <span>Percobaan {{ $a->attempt_no }} · {{ $a->submitted_at->translatedFormat('d M Y H:i') }}</span>
                                <a href="{{ route('exam.result', $a) }}" class="font-bold text-brand-700">{{ \App\Services\Scoring::fmt($a->score) }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

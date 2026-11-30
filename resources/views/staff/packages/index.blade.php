@extends('layouts.app')
@section('title', 'Paket')

@section('content')
@php($admin = auth()->user()->isAdmin())
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Paket Latihan &amp; Try Out</h1>
        <p class="text-sm text-slate-500">Satu paket = satu mata uji = satu sesi.</p>
    </div>
    @if($admin)<a href="{{ route('packages.create') }}" class="btn btn-primary">+ Buat paket</a>@endif
</div>

<form method="get" class="mb-4 flex flex-wrap gap-2">
    <select class="input w-auto" name="jenjang" onchange="this.form.submit()"><option value="">Semua jenjang</option>@foreach(['SD','SMP'] as $j)<option @selected(request('jenjang') === $j)>{{ $j }}</option>@endforeach</select>
    <select class="input w-auto" name="mode" onchange="this.form.submit()"><option value="">Semua jenis</option>@foreach(\App\Models\Package::MODES as $k => $v)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $v }}</option>@endforeach</select>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Paket</th><th>Jadwal</th><th>Soal</th><th>Peserta</th><th>Pembahasan</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse($packages as $p)
            @php($ws = $p->windowState())
            <tr>
                <td class="min-w-56">
                    <div class="font-bold">{{ $p->title }}</div>
                    <div class="mt-1 flex flex-wrap gap-1">
                        <span class="badge {{ $p->isTryout() ? 'badge-purple' : 'badge-green' }}">{{ $p->modeLabel() }}</span>
                        <span class="badge badge-blue">{{ $p->jenjang }}</span>
                        <span class="badge badge-gray">{{ $p->subject->code }}</span>
                        @unless($p->is_published)<span class="badge badge-red">Draf</span>@endunless
                    </div>
                </td>
                <td class="text-xs whitespace-nowrap">
                    @if($p->starts_at || $p->ends_at)
                        {{ $p->starts_at?->translatedFormat('d M Y H:i') ?? '—' }}<br>s.d. {{ $p->ends_at?->translatedFormat('d M Y H:i') ?? '—' }}
                    @else Kapan saja @endif
                    <div class="mt-1">
                        <span class="badge {{ ['open' => 'badge-green', 'upcoming' => 'badge-yellow', 'closed' => 'badge-gray'][$ws] }}">{{ ['open' => 'Dibuka', 'upcoming' => 'Belum dibuka', 'closed' => 'Ditutup'][$ws] }}</span>
                    </div>
                    <div class="mt-1 text-slate-500">{{ $p->hasTimer() ? $p->duration_minutes.' menit' : 'Tanpa timer' }}</div>
                </td>
                <td class="whitespace-nowrap">
                    <span @class(['font-bold', 'text-k-red' => $p->questions_count !== $p->target_questions])>{{ $p->questions_count }}</span><span class="text-slate-500"> / {{ $p->target_questions }}</span>
                </td>
                <td class="whitespace-nowrap">{{ $p->submitted_count }} selesai<br><span class="text-xs text-slate-500">{{ $p->students_count }} terdaftar</span></td>
                <td>
                    @if($p->isTryout())
                        <form method="post" action="{{ route('packages.explanation', $p) }}">
                            @csrf
                            <button class="badge {{ $p->explanation_released ? 'badge-green' : 'badge-gray' }} cursor-pointer" title="Klik untuk {{ $p->explanation_released ? 'menutup' : 'membuka' }}">
                                {{ $p->explanation_released ? 'Dibuka ✓' : 'Tertutup · buka' }}
                            </button>
                        </form>
                    @else
                        <span class="text-xs text-slate-500">Langsung setelah selesai</span>
                    @endif
                </td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('reports.package', $p) }}" class="btn btn-ghost btn-sm">Hasil</a>
                    @if($admin)
                        <a href="{{ route('packages.questions', $p) }}" class="btn btn-ghost btn-sm">Soal</a>
                        <a href="{{ route('packages.students', $p) }}" class="btn btn-ghost btn-sm">Peserta</a>
                        <a href="{{ route('packages.edit', $p) }}" class="btn btn-ghost btn-sm">Ubah</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada paket.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $packages->links() }}</div>
@endsection

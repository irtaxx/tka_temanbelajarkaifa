@extends('layouts.app')
@section('title', 'Siswa')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="page-title">Siswa</h1>
    @if(auth()->user()->isAdmin())<a href="{{ route('users.create') }}" class="btn btn-primary">+ Tambah siswa</a>@endif
</div>
<form method="get" class="mb-4 flex flex-wrap gap-2">
    <input class="input w-64" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, kelas">
    <select class="input w-auto" name="jenjang"><option value="">Semua jenjang</option>@foreach(['SD','SMP'] as $j)<option @selected(request('jenjang') === $j)>{{ $j }}</option>@endforeach</select>
    <button class="btn btn-secondary">Cari</button>
</form>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Nama</th><th>Username</th><th>Jenjang</th><th>Kelas</th><th class="text-center">Sesi selesai</th><th>Rata-rata</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse($students as $s)
            <tr>
                <td><a href="{{ route('students.show', $s) }}" class="font-semibold hover:text-brand-700">{{ $s->name }}</a> @unless($s->is_active)<span class="badge badge-red">Nonaktif</span>@endunless</td>
                <td class="font-mono text-xs">{{ $s->username }}</td>
                <td>{{ $s->jenjang }}</td>
                <td>{{ $s->kelas ?? '—' }}</td>
                <td class="text-center">{{ $s->done_count }}</td>
                <td class="font-bold tabular-nums">{{ $s->avg_score !== null ? \App\Services\Scoring::fmt($s->avg_score) : '—' }}</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('students.show', $s) }}" class="btn btn-ghost btn-sm">Rapor</a>
                    <form method="post" action="{{ route('students.reset', $s) }}" class="inline" onsubmit="return confirm('Reset password {{ addslashes($s->name) }}?')">@csrf<button class="btn btn-ghost btn-sm">Reset password</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada siswa.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $students->links() }}</div>
@endsection

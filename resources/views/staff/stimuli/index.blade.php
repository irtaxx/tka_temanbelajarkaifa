@extends('layouts.app')
@section('title', 'Stimulus')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Stimulus</h1>
        <p class="text-sm text-slate-500">Teks bacaan, tabel, grafik, atau gambar yang dipakai bersama oleh beberapa butir soal (soal grup).</p>
    </div>
    <a href="{{ route('stimuli.create') }}" class="btn btn-primary">+ Buat stimulus</a>
</div>

<form method="get" class="card card-pad mb-4 grid gap-3 sm:grid-cols-4">
    <input class="input sm:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari judul atau kode">
    <select class="input" name="jenjang"><option value="">Semua jenjang</option>@foreach(['SD','SMP'] as $j)<option @selected(request('jenjang') === $j)>{{ $j }}</option>@endforeach</select>
    <div class="flex gap-2">
        <select class="input" name="subject_id"><option value="">Semua mata uji</option>@foreach($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach</select>
        <button class="btn btn-secondary">Saring</button>
    </div>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Judul</th><th>Kode</th><th>Jenjang</th><th>Mata uji</th><th>Butir soal</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse($stimuli as $s)
            <tr>
                <td class="font-semibold"><a href="{{ route('stimuli.edit', $s) }}" class="hover:text-brand-700">{{ $s->title }}</a></td>
                <td class="font-mono text-xs">{{ $s->code ?? '—' }}</td>
                <td><span class="badge badge-blue">{{ $s->jenjang }}</span></td>
                <td>{{ $s->subject->name }}</td>
                <td>{{ $s->questions_count }}</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('questions.create', ['stimulus_id' => $s->id]) }}" class="btn btn-ghost btn-sm">+ Butir soal</a>
                    <a href="{{ route('stimuli.edit', $s) }}" class="btn btn-ghost btn-sm">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada stimulus.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $stimuli->links() }}</div>
@endsection

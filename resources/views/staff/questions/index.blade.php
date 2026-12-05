@extends('layouts.app')
@section('title', $used ? 'Soal Terpakai' : 'Soal Baru')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">{{ $used ? 'Soal Terpakai' : 'Soal Baru' }}</h1>
        <p class="text-sm text-slate-500">
            {{ $used ? 'Soal yang sudah masuk ke paket.' : 'Soal yang belum dipakai di paket mana pun.' }}
            {{ $questions->total() }} soal sesuai saringan.
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('questions.import') }}" class="btn btn-secondary">Import dari Excel</a>
        <a href="{{ route('questions.create') }}" class="btn btn-primary">+ Tulis soal</a>
    </div>
</div>

<div class="mb-4 inline-flex rounded-lg border border-line bg-white p-1 text-sm font-semibold">
    <a href="{{ route('questions.index', request()->except('page')) }}" class="rounded-md px-4 py-1.5 {{ $used ? 'text-slate-600 hover:text-brand-700' : 'bg-brand-500 text-white' }}">Soal Baru <span class="ml-1 opacity-75">{{ $counts['baru'] }}</span></a>
    <a href="{{ route('questions.used', request()->except('page')) }}" class="rounded-md px-4 py-1.5 {{ $used ? 'bg-brand-500 text-white' : 'text-slate-600 hover:text-brand-700' }}">Soal Terpakai <span class="ml-1 opacity-75">{{ $counts['terpakai'] }}</span></a>
</div>

<form method="get" class="card card-pad mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6"
      x-data="{ jenjang: @js(request('jenjang', '')), subject: @js((string) request('subject_id', '')), matrix: @js($matrix),
                get subs() { return this.matrix.filter(s => (!this.jenjang || s.jenjang === this.jenjang) && (!this.subject || String(s.subject_id) === this.subject)); } }">
    <input class="input lg:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari teks pertanyaan">
    <select class="input" name="jenjang" x-model="jenjang">
        <option value="">Semua jenjang</option><option>SD</option><option>SMP</option>
    </select>
    <select class="input" name="subject_id" x-model="subject">
        <option value="">Semua mata uji</option>
        @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
    </select>
    <select class="input" name="subtopic_id">
        <option value="">Semua Sub Materi</option>
        <template x-for="s in subs" :key="s.id"><option :value="s.id" x-text="s.jenjang + ' · ' + s.label" :selected="String(s.id) === @js((string) request('subtopic_id'))"></option></template>
    </select>
    <div class="flex gap-2">
        <select class="input" name="type">
            <option value="">Semua tipe</option>
            @foreach(\App\Models\Question::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
        </select>
        <button class="btn btn-secondary">Saring</button>
    </div>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th class="w-12">#</th><th>Pertanyaan</th><th>Tag</th><th>Tipe</th>@if($used)<th>Dipakai di paket</th>@endif<th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse($questions as $q)
            <tr>
                <td class="font-mono text-xs text-slate-500">{{ $q->id }}</td>
                <td class="min-w-64">
                    <a href="{{ route('questions.show', $q) }}" class="font-medium hover:text-brand-700" data-math>{{ $q->plainExcerpt() }}</a>
                    @if($q->stimulus)<div class="mt-1 text-xs text-slate-500">Grup: {{ $q->stimulus->title }}</div>@endif
                </td>
                <td class="text-xs">
                    <span class="badge badge-blue">{{ $q->jenjang }}</span>
                    <span class="badge badge-gray">{{ $q->subject->code }}</span>
                    <div class="mt-1 text-slate-600">{{ $q->subtopic->topic->name }} › {{ $q->subtopic->name }}</div>
                </td>
                <td><span class="badge {{ ['pg' => 'badge-gray', 'mcma' => 'badge-purple', 'kategori' => 'badge-yellow'][$q->type] }}">{{ $q->typeLabel() }}</span></td>
                @if($used)
                    <td class="min-w-44 text-xs">
                        @foreach($q->packages as $p)
                            <a href="{{ route('reports.package', $p) }}" class="block truncate text-brand-700 hover:underline" title="{{ $p->title }}">{{ $p->title }}</a>
                        @endforeach
                    </td>
                @endif
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('questions.show', $q) }}" class="btn btn-ghost btn-sm">Lihat</a>
                    <a href="{{ route('questions.edit', $q) }}" class="btn btn-ghost btn-sm">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">
                @if($used) Belum ada soal yang dipakai di paket. @else Tidak ada soal baru. Semua soal sudah dipakai di paket, atau <a class="font-semibold text-brand-700" href="{{ route('questions.create') }}">tulis soal baru</a>. @endif
            </td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $questions->links() }}</div>
@endsection

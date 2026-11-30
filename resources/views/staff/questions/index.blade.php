@extends('layouts.app')
@section('title', 'Bank Soal')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Bank Soal</h1>
        <p class="text-sm text-slate-500">{{ $questions->total() }} soal sesuai saringan.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('questions.import') }}" class="btn btn-secondary">Import dari Excel</a>
        <a href="{{ route('questions.create') }}" class="btn btn-primary">+ Tulis soal</a>
    </div>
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
        <thead><tr><th class="w-12">#</th><th>Pertanyaan</th><th>Tag</th><th>Tipe</th><th>Paket</th><th class="text-right">Aksi</th></tr></thead>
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
                <td class="text-center">{{ $q->packages_count }}</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('questions.show', $q) }}" class="btn btn-ghost btn-sm">Lihat</a>
                    <a href="{{ route('questions.edit', $q) }}" class="btn btn-ghost btn-sm">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada soal yang cocok. <a class="font-semibold text-brand-700" href="{{ route('questions.create') }}">Tulis soal pertama</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $questions->links() }}</div>
@endsection

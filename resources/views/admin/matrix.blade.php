@extends('layouts.app')
@section('title', 'Matriks Asesmen')

@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Matriks Asesmen</h1>
        <p class="text-sm text-slate-500">Struktur Mata Uji → Materi → Sub Materi. Dipakai untuk tag soal, pilihan Sub Materi paket, dan rapor capaian.</p>
    </div>
    <div class="inline-flex rounded-lg border border-slate-300 bg-white p-1">
        @foreach(['SD','SMP'] as $j)
            <a href="{{ route('matrix.index', ['jenjang' => $j]) }}" class="rounded-md px-4 py-1.5 text-sm font-bold {{ $jenjang === $j ? 'bg-brand-500 text-white' : 'text-slate-600' }}">{{ $j }}</a>
        @endforeach
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2">
@foreach($subjects as $subject)
    <section class="card card-pad">
        <div class="mb-3 flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <h2 class="text-lg font-extrabold">{{ $subject->name }}</h2>
            <span class="badge badge-blue">{{ $jenjang }}</span>
        </div>

        <div class="space-y-4">
        @forelse($topics[$subject->id] ?? [] as $topic)
            <div class="rounded-lg border border-slate-200" x-data="{ edit: false }">
                <div class="flex items-center gap-2 bg-slate-50 px-3 py-2">
                    <template x-if="!edit">
                        <div class="flex flex-1 items-center gap-2">
                            <span class="font-bold">{{ $topic->name }}</span>
                            <button type="button" class="text-xs font-semibold text-brand-700" @click="edit = true">Ubah</button>
                        </div>
                    </template>
                    <template x-if="edit">
                        <form method="post" action="{{ route('matrix.topic.update', $topic) }}" class="flex flex-1 gap-2">
                            @csrf @method('put')
                            <input class="input py-1" name="name" value="{{ $topic->name }}" required>
                            <button class="btn btn-primary btn-sm">Simpan</button>
                            <button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button>
                        </form>
                    </template>
                    <form method="post" action="{{ route('matrix.topic.destroy', $topic) }}" onsubmit="return confirm('Hapus Materi {{ addslashes($topic->name) }} beserta Sub Materinya?')">
                        @csrf @method('delete')<button class="text-xs font-semibold text-k-red">Hapus</button>
                    </form>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach($topic->subtopics as $st)
                    <li class="flex items-center gap-2 px-3 py-1.5 text-sm" x-data="{ e: false }">
                        <template x-if="!e">
                            <div class="flex flex-1 items-center gap-2">
                                <span>{{ $st->name }}</span>
                                <span class="badge badge-gray">{{ $st->questions_count }} soal</span>
                            </div>
                        </template>
                        <template x-if="e">
                            <form method="post" action="{{ route('matrix.subtopic.update', $st) }}" class="flex flex-1 gap-2">
                                @csrf @method('put')
                                <input class="input py-1" name="name" value="{{ $st->name }}" required>
                                <button class="btn btn-primary btn-sm">Simpan</button>
                            </form>
                        </template>
                        <button type="button" class="text-xs font-semibold text-brand-700" @click="e = !e" x-text="e ? 'Batal' : 'Ubah'">Ubah</button>
                        <form method="post" action="{{ route('matrix.subtopic.destroy', $st) }}" onsubmit="return confirm('Hapus Sub Materi ini?')">
                            @csrf @method('delete')<button class="text-xs font-semibold text-k-red">Hapus</button>
                        </form>
                    </li>
                    @endforeach
                    <li class="px-3 py-2">
                        <form method="post" action="{{ route('matrix.subtopic.store', $topic) }}" class="flex gap-2">
                            @csrf
                            <input class="input py-1" name="name" placeholder="Sub Materi baru" required>
                            <button class="btn btn-secondary btn-sm whitespace-nowrap">+ Sub Materi</button>
                        </form>
                    </li>
                </ul>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada Materi untuk {{ $subject->name }} jenjang {{ $jenjang }}.</p>
        @endforelse
        </div>

        <form method="post" action="{{ route('matrix.topic.store') }}" class="mt-4 flex gap-2 border-t border-slate-100 pt-4">
            @csrf
            <input type="hidden" name="subject_id" value="{{ $subject->id }}">
            <input type="hidden" name="jenjang" value="{{ $jenjang }}">
            <input class="input" name="name" placeholder="Nama Materi baru, mis. Bilangan" required>
            <button class="btn btn-primary whitespace-nowrap">+ Materi</button>
        </form>
    </section>
@endforeach
</div>
@endsection

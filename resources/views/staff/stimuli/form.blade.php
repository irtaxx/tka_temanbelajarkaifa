@extends('layouts.app')
@section('title', $stimulus->exists ? 'Ubah stimulus' : 'Buat stimulus')

@section('content')
<a href="{{ route('stimuli.index') }}" class="text-sm font-semibold text-brand-700">← Stimulus</a>
<h1 class="page-title mt-2 mb-4">{{ $stimulus->exists ? 'Ubah stimulus' : 'Buat stimulus' }}</h1>

<div class="grid gap-6 lg:grid-cols-3">
    <form method="post" action="{{ $stimulus->exists ? route('stimuli.update', $stimulus) : route('stimuli.store') }}" class="card card-pad space-y-4 lg:col-span-2">
        @csrf @if($stimulus->exists) @method('put') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label" for="title">Judul</label>
                <input class="input" id="title" name="title" value="{{ old('title', $stimulus->title) }}" required placeholder="mis. Cerita: Layang-Layang Raka">
            </div>
            <div>
                <label class="label" for="jenjang">Jenjang</label>
                <select class="input" id="jenjang" name="jenjang">@foreach(['SD','SMP'] as $j)<option @selected(old('jenjang', $stimulus->jenjang) === $j)>{{ $j }}</option>@endforeach</select>
            </div>
            <div>
                <label class="label" for="subject_id">Mata uji</label>
                <select class="input" id="subject_id" name="subject_id">@foreach($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id', $stimulus->subject_id) == $s->id)>{{ $s->name }}</option>@endforeach</select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="code">Kode (opsional)</label>
                <input class="input font-mono" id="code" name="code" value="{{ old('code', $stimulus->code) }}" placeholder="mis. SD-BIND-SASTRA-2">
                <p class="help">Dipakai untuk merujuk stimulus dari file import Excel.</p>
            </div>
        </div>
        <div>
            <label class="label">Isi stimulus</label>
            @include('partials.editor', ['name' => 'content', 'value' => old('content', $stimulus->content)])
        </div>
        <div class="flex justify-between gap-2">
            @if($stimulus->exists)
                <button form="del-stim" class="btn btn-secondary text-k-red">Hapus</button>
            @else <span></span> @endif
            <button class="btn btn-primary">Simpan stimulus</button>
        </div>
    </form>
    @if($stimulus->exists)
        <form id="del-stim" method="post" action="{{ route('stimuli.destroy', $stimulus) }}" onsubmit="return confirm('Hapus stimulus ini?')">@csrf @method('delete')</form>
    @endif

    <div class="card card-pad h-fit">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-extrabold">Butir soal</h2>
            @if($stimulus->exists)<a href="{{ route('questions.create', ['stimulus_id' => $stimulus->id]) }}" class="btn btn-primary btn-sm">+ Butir</a>@endif
        </div>
        @if($stimulus->exists && $stimulus->questions->count())
            <ol class="space-y-2 text-sm">
                @foreach($stimulus->questions as $q)
                    <li class="rounded-lg border border-slate-200 p-2">
                        <a href="{{ route('questions.show', $q) }}" class="font-medium hover:text-brand-700" data-math>{{ $loop->iteration }}. {{ $q->plainExcerpt(80) }}</a>
                        <div class="mt-1 text-xs text-slate-500">{{ $q->typeLabel() }} · {{ $q->subtopic->name }}</div>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-sm text-slate-500">{{ $stimulus->exists ? 'Belum ada butir soal.' : 'Simpan stimulus dulu, lalu tambahkan butir soalnya.' }}</p>
        @endif
    </div>
</div>
@endsection

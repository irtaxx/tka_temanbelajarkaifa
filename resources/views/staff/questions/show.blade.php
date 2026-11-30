@extends('layouts.app')
@section('title', 'Soal #'.$question->id)

@section('content')
<a href="{{ route('questions.index') }}" class="text-sm font-semibold text-brand-700">← Bank Soal</a>
<div class="mt-2 mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        <h1 class="page-title">Soal #{{ $question->id }}</h1>
        <span class="badge badge-blue">{{ $question->jenjang }}</span>
        <span class="badge badge-gray">{{ $question->subject->name }}</span>
        <span class="badge badge-purple">{{ $question->typeLabel() }}</span>
    </div>
    <div class="flex gap-2">
        @if($question->stimulus)
            <a href="{{ route('questions.create', ['stimulus_id' => $question->stimulus_id]) }}" class="btn btn-secondary">+ Butir lain di stimulus ini</a>
        @endif
        <a href="{{ route('questions.edit', $question) }}" class="btn btn-primary">Ubah</a>
        <form method="post" action="{{ route('questions.destroy', $question) }}" onsubmit="return confirm('Hapus soal ini?')">
            @csrf @method('delete')<button class="btn btn-secondary text-k-red">Hapus</button>
        </form>
    </div>
</div>
<p class="mb-4 text-sm text-slate-600">{{ $question->subtopic->topic->name }} › <b>{{ $question->subtopic->name }}</b> · dibuat oleh {{ $question->creator?->name ?? '—' }}</p>

<div class="grid gap-6 {{ $question->stimulus ? 'lg:grid-cols-2' : '' }}">
    @if($question->stimulus)
        <div class="card card-pad">
            <div class="mb-2 flex items-center justify-between">
                <div class="text-xs font-bold tracking-wide text-brand-700 uppercase">Stimulus</div>
                <a href="{{ route('stimuli.edit', $question->stimulus) }}" class="text-xs font-semibold text-brand-700">Ubah stimulus</a>
            </div>
            <h2 class="mb-2 font-bold">{{ $question->stimulus->title }}</h2>
            <div class="rich">{!! $question->stimulus->content !!}</div>
        </div>
    @endif
    <div class="space-y-4">
        <div class="card card-pad">
            <div class="mb-2 text-xs font-bold tracking-wide text-slate-500 uppercase">Pratinjau · kunci ditandai hijau</div>
            @include('partials.question-view', ['question' => $question, 'showKey' => true])
        </div>
        <div class="card card-pad">
            <div class="mb-2 text-xs font-bold tracking-wide text-slate-500 uppercase">Pembahasan</div>
            @if($question->explanation)<div class="rich">{!! $question->explanation !!}</div>@else<p class="text-sm text-slate-500">Belum ada pembahasan.</p>@endif
        </div>
    </div>
</div>
@endsection

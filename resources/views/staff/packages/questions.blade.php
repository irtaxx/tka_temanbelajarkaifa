@extends('layouts.app')
@section('title', 'Pilih soal · '.$package->title)

@section('content')
<a href="{{ route('packages.index') }}" class="text-sm font-semibold text-brand-700">← Paket</a>
<h1 class="page-title mt-2 mb-1">{{ $package->title }}</h1>
@include('staff.packages.steps', ['step' => 2])

@php($blockData = $blocks->map(fn ($b) => ['key' => $b['key'], 'ids' => $b['ids']])->values())
<form method="post" action="{{ route('packages.questions.sync', $package) }}"
      x-data="{
        selected: @js(array_map('intval', $selected)),
        target: {{ $package->target_questions }},
        blocks: @js($blockData),
        has(id) { return this.selected.includes(id); },
        blockOn(b) { return b.ids.every(id => this.selected.includes(id)); },
        toggleBlock(b, on) { b.ids.forEach(id => { const i = this.selected.indexOf(id); if (on && i < 0) this.selected.push(id); if (!on && i >= 0) this.selected.splice(i, 1); }); },
        randomFill() {
            this.selected = [];
            const pool = [...this.blocks].sort(() => Math.random() - 0.5);
            for (const b of pool) { if (this.selected.length + b.ids.length <= this.target) this.selected.push(...b.ids); }
        },
      }">
    @csrf @method('put')
    <div class="sticky top-[68px] z-20 mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white/95 p-3 backdrop-blur">
        <div class="text-sm">
            Terpilih <b class="text-lg" :class="selected.length === target ? 'text-green-700' : 'text-k-orange'" x-text="selected.length"></b> dari target <b x-text="target"></b> soal
            <span class="text-xs text-slate-500">· {{ $blocks->sum(fn ($b) => $b['questions']->count()) }} soal tersedia di Sub Materi terpilih</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-secondary btn-sm" @click="randomFill()">Pilih acak sesuai target</button>
            <button type="button" class="btn btn-secondary btn-sm" @click="selected = []">Kosongkan</button>
            <button class="btn btn-primary btn-sm">Simpan pilihan soal</button>
        </div>
    </div>

    @if($blocks->isEmpty())
        <div class="card card-pad text-center text-slate-500">
            Belum ada soal di Bank Soal untuk Sub Materi paket ini.
            <a href="{{ route('questions.create', ['jenjang' => $package->jenjang, 'subject_id' => $package->subject_id]) }}" class="font-semibold text-brand-700">Tulis soal</a>.
        </div>
    @endif

    <div class="space-y-3">
    @foreach($blocks as $bi => $b)
        <div class="card overflow-hidden" :class="blockOn(blocks[{{ $bi }}]) ? 'ring-2 ring-brand-400' : ''">
            @if($b['stimulus'])
                <label class="flex cursor-pointer items-start gap-3 bg-brand-50 p-3">
                    <input type="checkbox" class="mt-1 rounded" :checked="blockOn(blocks[{{ $bi }}])" @change="toggleBlock(blocks[{{ $bi }}], $event.target.checked)">
                    <div>
                        <div class="text-xs font-bold tracking-wide text-brand-700 uppercase">Soal grup · {{ $b['questions']->count() }} butir</div>
                        <div class="font-bold">{{ $b['stimulus']->title }}</div>
                    </div>
                </label>
            @endif
            <div class="divide-y divide-slate-100">
                @foreach($b['questions'] as $q)
                    <label class="flex cursor-pointer items-start gap-3 p-3 {{ $b['stimulus'] ? 'pl-10' : '' }}">
                        @if($b['stimulus'])
                            <input type="checkbox" class="mt-1 rounded" name="questions[]" value="{{ $q->id }}" :checked="has({{ $q->id }})" disabled>
                            <input type="hidden" name="questions[]" value="{{ $q->id }}" :disabled="!has({{ $q->id }})">
                        @else
                            <input type="checkbox" class="mt-1 rounded" name="questions[]" value="{{ $q->id }}" x-model.number="selected">
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="text-sm" data-math>{{ $q->plainExcerpt(160) }}</div>
                            <div class="mt-1 flex flex-wrap gap-1 text-xs">
                                <span class="badge badge-gray">{{ $q->typeLabel() }}</span>
                                <span class="text-slate-500">{{ $q->subtopic->topic->name }} › {{ $q->subtopic->name }}</span>
                                <a href="{{ route('questions.show', $q) }}" target="_blank" class="font-semibold text-brand-700" @click.stop>Lihat</a>
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach
    </div>
</form>
@endsection

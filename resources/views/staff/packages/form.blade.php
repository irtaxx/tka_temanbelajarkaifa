@extends('layouts.app')
@section('title', $package->exists ? 'Ubah paket' : 'Buat paket')

@section('content')
<a href="{{ route('packages.index') }}" class="text-sm font-semibold text-brand-700">← Paket</a>
<h1 class="page-title mt-2 mb-1">{{ $package->exists ? 'Ubah paket' : 'Buat paket baru' }}</h1>
@include('staff.packages.steps', ['step' => 1])

<form method="post" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}"
      x-data="{
        jenjang: @js(old('jenjang', $package->jenjang)),
        subject_id: @js((string) old('subject_id', $package->subject_id)),
        mode: @js(old('mode', $package->mode)),
        topics: @js($topics),
        selected: @js(array_map('intval', $selected)),
        get list() { return this.topics.filter(t => t.jenjang === this.jenjang && String(t.subject_id) === this.subject_id); },
        toggleTopic(t, on) { t.subs.forEach(s => { const i = this.selected.indexOf(s.id); if (on && i < 0) this.selected.push(s.id); if (!on && i >= 0) this.selected.splice(i, 1); }); },
        allIn(t) { return t.subs.length && t.subs.every(s => this.selected.includes(s.id)); },
      }" class="grid gap-6 lg:grid-cols-3">
    @csrf @if($package->exists) @method('put') @endif

    <div class="card card-pad space-y-4 lg:col-span-2">
        <div>
            <label class="label" for="title">Judul paket</label>
            <input class="input" id="title" name="title" value="{{ old('title', $package->title) }}" required placeholder="mis. Try Out 2 – Matematika SD">
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="mode">Jenis</label>
                <select class="input" id="mode" name="mode" x-model="mode">@foreach(\App\Models\Package::MODES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div>
                <label class="label" for="jenjang">Jenjang</label>
                <select class="input" id="jenjang" name="jenjang" x-model="jenjang" @change="selected = []"><option>SD</option><option>SMP</option></select>
            </div>
            <div>
                <label class="label" for="subject_id">Mata uji</label>
                <select class="input" id="subject_id" name="subject_id" x-model="subject_id" @change="selected = []" required>
                    <option value="">Pilih</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600" x-show="mode === 'tryout'">Try Out: dikerjakan <b>sekali</b>, wajib timer, pembahasan dibuka manual oleh tentor.</p>
        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600" x-show="mode === 'latihan'" x-cloak>Latihan: boleh diulang, timer opsional, pembahasan langsung terbuka setelah selesai.</p>

        <div>
            <div class="label">Sub Materi yang diujikan</div>
            <p class="help mb-2" x-show="!subject_id">Pilih jenjang dan mata uji dulu.</p>
            <div class="space-y-3">
                <template x-for="t in list" :key="t.id">
                    <div class="rounded-lg border border-slate-200 p-3">
                        <label class="flex items-center gap-2 font-bold"><input type="checkbox" class="rounded" :checked="allIn(t)" @change="toggleTopic(t, $event.target.checked)"> <span x-text="t.name"></span></label>
                        <div class="mt-2 grid gap-1 pl-6 sm:grid-cols-2">
                            <template x-for="s in t.subs" :key="s.id">
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="rounded" name="subtopics[]" :value="s.id" x-model.number="selected"> <span x-text="s.name"></span></label>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <div>
            <label class="label" for="description">Keterangan untuk siswa (opsional)</label>
            <textarea class="input" id="description" name="description" rows="3">{{ old('description', $package->description) }}</textarea>
        </div>
    </div>

    <div class="space-y-4">
        <div class="card card-pad space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="target_questions">Jumlah soal</label>
                    <input class="input" type="number" min="1" id="target_questions" name="target_questions" value="{{ old('target_questions', $package->target_questions) }}">
                </div>
                <div>
                    <label class="label" for="duration_minutes">Durasi (menit)</label>
                    <input class="input" type="number" min="5" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $package->duration_minutes) }}">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm" x-show="mode === 'latihan'" x-cloak><input type="checkbox" class="rounded" name="use_timer" value="1" @checked(old('use_timer', $package->use_timer))> Pakai timer</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="rounded" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $package->shuffle_questions))> Acak urutan soal <span class="text-xs text-slate-500">(soal grup tetap satu blok)</span></label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="rounded" name="shuffle_options" value="1" @checked(old('shuffle_options', $package->shuffle_options))> Acak urutan opsi PG/MCMA</label>
        </div>
        <div class="card card-pad space-y-4">
            <div>
                <label class="label" for="starts_at">Dibuka</label>
                <input class="input" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $package->starts_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div>
                <label class="label" for="ends_at">Ditutup</label>
                <input class="input" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $package->ends_at?->format('Y-m-d\TH:i')) }}">
                <p class="help">Kosongkan untuk tanpa batas. Soal tidak bisa diakses sebelum waktu buka. Untuk Try Out, sesi otomatis berakhir paling lambat saat paket ditutup.</p>
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" class="rounded" name="is_published" value="1" @checked(old('is_published', $package->is_published))> Terbit (terlihat oleh siswa terdaftar)</label>
        </div>
        <div class="flex flex-col gap-2">
            <button class="btn btn-primary">{{ $package->exists ? 'Simpan perubahan' : 'Simpan & pilih soal' }}</button>
            @if($package->exists)
                <button form="del-pkg" class="btn btn-secondary text-k-red">Hapus paket</button>
            @endif
        </div>
    </div>
</form>
@if($package->exists)
    <form id="del-pkg" method="post" action="{{ route('packages.destroy', $package) }}" onsubmit="return confirm('Hapus paket ini?')">@csrf @method('delete')</form>
@endif
@endsection

@extends('layouts.app')
@section('title', $question->exists ? 'Ubah soal' : 'Tulis soal')

@section('content')
<a href="{{ route('questions.index') }}" class="text-sm font-semibold text-brand-700">← Bank Soal</a>
<div class="mt-2 mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="page-title">{{ $question->exists ? 'Ubah soal #'.$question->id : 'Tulis soal baru' }}</h1>
    @if($question->exists && $question->packages()->exists())
        <span class="badge badge-yellow">Dipakai di {{ $question->packages()->count() }} paket · perubahan berlaku untuk sesi berikutnya</span>
    @endif
</div>

<form method="post" action="{{ $question->exists ? route('questions.update', $question) : route('questions.store') }}"
      x-data="questionForm({
        jenjang: @js(old('jenjang', $question->jenjang)),
        subject_id: @js((string) old('subject_id', $question->subject_id)),
        subtopic_id: @js((string) old('subtopic_id', $question->subtopic_id)),
        type: @js(old('type', $question->type)),
        stimulus_id: @js((string) old('stimulus_id', $question->stimulus_id)),
        matrix: @js($matrix),
        stimuli: @js($stimuli),
        opts: @js($opts),
        labels: @js(array_values($labels)),
      })" class="mx-auto max-w-5xl space-y-5">
    @csrf @if($question->exists) @method('put') @endif

    {{-- LANGKAH 1: identitas soal dipilih paling awal --}}
    <section class="card card-pad">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-500 text-sm font-bold text-white">1</span>
            <div>
                <h2 class="font-bold">Identitas soal</h2>
                <p class="text-xs text-slate-500">Pilih dulu jenjang, mata uji, Sub Materi, dan tipe soal sebelum menulis.</p>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="jenjang">Jenjang</label>
                <select class="input" id="jenjang" name="jenjang" x-model="jenjang" @change="subtopic_id=''; stimulus_id=''" required>
                    <option value="">Pilih jenjang</option><option>SD</option><option>SMP</option>
                </select>
            </div>
            <div>
                <label class="label" for="subject_id">Mata uji</label>
                <select class="input" id="subject_id" name="subject_id" x-model="subject_id" @change="subtopic_id=''; stimulus_id=''" required>
                    <option value="">Pilih mata uji</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="subtopic_id">Materi › Sub Materi</label>
                <select class="input" id="subtopic_id" name="subtopic_id" x-model="subtopic_id" :disabled="!subject_id" required>
                    <option value="">Pilih Sub Materi</option>
                    <template x-for="s in subtopics" :key="s.id"><option :value="String(s.id)" x-text="s.label" :selected="String(s.id) === subtopic_id"></option></template>
                </select>
                <p class="help" x-show="subject_id && !subtopics.length">Belum ada Sub Materi untuk pilihan ini. Tambahkan di menu Matriks Asesmen.</p>
            </div>
            <div>
                <label class="label" for="type">Tipe soal</label>
                <select class="input" id="type" name="type" x-model="type">
                    @foreach(\App\Models\Question::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="stimulus_id">Stimulus (khusus soal grup)</label>
                <select class="input" id="stimulus_id" name="stimulus_id" x-model="stimulus_id" :disabled="!subject_id">
                    <option value="">— Soal tunggal (tanpa stimulus) —</option>
                    <template x-for="s in stimulusList" :key="s.id"><option :value="String(s.id)" x-text="(s.code ? s.code + ' · ' : '') + s.title" :selected="String(s.id) === stimulus_id"></option></template>
                </select>
                <p class="help"><a href="{{ route('stimuli.create') }}" target="_blank" class="font-semibold text-brand-700">+ Buat stimulus baru</a> (terbuka di tab baru; muat ulang halaman ini setelahnya)</p>
            </div>
            <div x-show="stimulus_id" x-cloak>
                <label class="label" for="stimulus_order">Urutan dalam stimulus</label>
                <input class="input" type="number" min="0" id="stimulus_order" name="stimulus_order" value="{{ old('stimulus_order', $question->stimulus_order) }}">
            </div>
        </div>
    </section>

    <div x-show="!ready" class="rounded-xl border border-dashed border-brand-300 bg-brand-50 p-4 text-center text-sm text-brand-800">
        Pilih <b>jenjang</b>, <b>mata uji</b>, dan <b>Sub Materi</b> di atas terlebih dahulu untuk mulai menulis soal.
    </div>

    {{-- LANGKAH 2–4: isi soal, aktif setelah identitas lengkap --}}
    <div class="space-y-5 transition" :class="!ready && 'pointer-events-none opacity-40 select-none'" :aria-disabled="!ready">
        <section class="card card-pad space-y-2">
            <div class="mb-2 flex items-center gap-3">
                <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-500 text-sm font-bold text-white">2</span>
                <h2 class="font-bold">Pertanyaan</h2>
            </div>
            @include('partials.editor', ['name' => 'body', 'value' => old('body', $question->body)])
            <p class="help">Rumus: tombol ∑ Rumus atau ketik LaTeX di antara tanda <code>$</code>, mis. <code>$\frac{3}{4}$</code>. Tombol ⇥ Alinea membuat baris pertama paragraf menjorok.</p>
        </section>

        <section class="card card-pad space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-500 text-sm font-bold text-white">3</span>
                    <div>
                        <h2 class="font-bold" x-text="type === 'kategori' ? 'Pernyataan & kunci' : 'Opsi jawaban & kunci'"></h2>
                        <p class="text-xs text-slate-500" x-show="type === 'pg'">Pilih tepat satu jawaban benar.</p>
                        <p class="text-xs text-slate-500" x-show="type === 'mcma'">Centang semua jawaban benar (lebih dari satu). Skor diberikan jika siswa memilih tepat semua kunci.</p>
                        <p class="text-xs text-slate-500" x-show="type === 'kategori'">Tiap pernyataan dijawab dengan salah satu label. Skor diberikan jika semua baris benar.</p>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" @click="addOpt()" x-show="opts.length < 10" x-text="type === 'kategori' ? '+ Pernyataan' : '+ Opsi'"></button>
            </div>

            <div x-show="type === 'kategori'" class="rounded-lg bg-slate-50 p-3">
                <div class="label">Label respons</div>
                <div class="flex flex-wrap items-center gap-2">
                    <template x-for="(l, li) in labels" :key="li">
                        <div class="flex items-center gap-1">
                            <input class="input w-36 py-1" name="labels[]" x-model="labels[li]" :disabled="type !== 'kategori'">
                            <button type="button" class="text-xs text-k-red" x-show="labels.length > 2" @click="labels.splice(li, 1)" aria-label="Hapus label">✕</button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-ghost btn-sm" x-show="labels.length < 5" @click="labels.push('')">+ Label</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="labels = ['Benar','Salah']">Benar/Salah</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="labels = ['Sesuai','Tidak Sesuai']">Sesuai/Tidak Sesuai</button>
                </div>
            </div>

            <template x-for="(o, i) in opts" :key="o.uid">
                <div class="rounded-lg border p-3" :class="isKey(o) ? 'border-green-500 bg-green-50/50' : 'border-slate-200'">
                    <input type="hidden" :name="'options[' + i + '][id]'" :value="o.id ?? ''">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-bold" x-text="type === 'kategori' ? 'Pernyataan ' + (i + 1) : 'Opsi ' + String.fromCharCode(65 + i)"></span>
                        <div class="flex items-center gap-3">
                            <template x-if="type === 'pg'">
                                <label class="flex items-center gap-1.5 text-sm font-semibold"><input type="radio" name="__pg_key" :checked="o.correct" @change="setOnly(i)"> Jawaban benar</label>
                            </template>
                            <template x-if="type === 'mcma'">
                                <label class="flex items-center gap-1.5 text-sm font-semibold"><input type="checkbox" class="rounded" x-model="o.correct"> Jawaban benar</label>
                            </template>
                            <template x-if="type === 'kategori'">
                                <label class="flex items-center gap-1.5 text-sm font-semibold">Kunci
                                    <select class="input w-auto py-1" :name="'options[' + i + '][cat]'" x-model="o.cat">
                                        <option value="">pilih</option>
                                        <template x-for="(l, li) in labels" :key="li"><option :value="li" x-text="l || ('Label ' + (li + 1))" :selected="String(o.cat) === String(li)"></option></template>
                                    </select>
                                </label>
                            </template>
                            <input type="hidden" :name="'options[' + i + '][correct]'" :value="type !== 'kategori' && o.correct ? 1 : ''">
                            <button type="button" class="text-xs font-semibold text-slate-500 disabled:opacity-30" @click="move(i, -1)" :disabled="i === 0" aria-label="Naik">↑</button>
                            <button type="button" class="text-xs font-semibold text-slate-500 disabled:opacity-30" @click="move(i, 1)" :disabled="i === opts.length - 1" aria-label="Turun">↓</button>
                            <button type="button" class="text-xs font-semibold text-k-red" @click="opts.splice(i, 1)" x-show="opts.length > 1">Hapus</button>
                        </div>
                    </div>
                    @include('partials.editor', ['bind' => "'options[' + i + '][content]'", 'valueJs' => 'o.content', 'small' => true])
                </div>
            </template>
        </section>

        <section class="card card-pad space-y-2">
            <div class="mb-2 flex items-center gap-3">
                <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-500 text-sm font-bold text-white">4</span>
                <div>
                    <h2 class="font-bold">Pembahasan / langkah penyelesaian</h2>
                    <p class="text-xs text-slate-500">Ditampilkan ke siswa setelah sesi selesai (Latihan) atau setelah tentor membuka pembahasan (Try Out).</p>
                </div>
            </div>
            @include('partials.editor', ['name' => 'explanation', 'value' => old('explanation', $question->explanation)])
        </section>
    </div>

    {{-- Tombol simpan --}}
    <div class="sticky bottom-0 z-10 -mx-1 flex flex-wrap items-center justify-end gap-2 rounded-xl border border-line bg-white/95 p-3 backdrop-blur">
        <span class="mr-auto text-xs text-slate-500" x-show="!ready">Identitas soal belum lengkap.</span>
        <a href="{{ route('questions.index') }}" class="btn btn-secondary">Batal</a>
        <button class="btn btn-secondary" name="after" value="new" :disabled="!ready">Simpan &amp; tulis soal berikutnya</button>
        <button class="btn btn-primary" name="after" value="show" :disabled="!ready">Simpan soal</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
function questionForm(init) {
    let uid = 0;
    return {
        ...init,
        opts: init.opts.map(o => ({ ...o, uid: ++uid, cat: o.cat === null || o.cat === undefined ? '' : String(o.cat) })),
        get subtopics() { return this.matrix.filter(s => s.jenjang === this.jenjang && String(s.subject_id) === String(this.subject_id)); },
        get stimulusList() { return this.stimuli.filter(s => s.jenjang === this.jenjang && String(s.subject_id) === String(this.subject_id)); },
        get ready() { return !!(this.jenjang && this.subject_id && this.subtopic_id); },
        addOpt() { this.opts.push({ id: null, content: '', correct: false, cat: '', uid: ++uid }); },
        setOnly(i) { this.opts.forEach((o, j) => o.correct = j === i); },
        move(i, d) { const o = this.opts.splice(i, 1)[0]; this.opts.splice(i + d, 0, o); },
        isKey(o) { return this.type === 'kategori' ? o.cat !== '' : o.correct; },
        init() {
            this.$watch('type', (t) => {
                if (t === 'pg' && this.opts.filter(o => o.correct).length > 1) {
                    const first = this.opts.findIndex(o => o.correct); this.setOnly(first);
                }
            });
        },
    };
}
</script>
@endpush

{{-- Isi rapor satu sesi. Param: $attempt, $package, $breakdown, $category, $review, $showExplanation, $staffView --}}
@php($S = \App\Services\Scoring::class)
@php($dur = $attempt->submitted_at ? (int) $attempt->started_at->diffInMinutes($attempt->submitted_at) : null)
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-1">
        <div class="bg-brand-500 p-5 text-center text-white">
            <div class="text-sm font-semibold text-brand-100">Nilai</div>
            <div class="text-5xl font-extrabold tabular-nums">{{ $S::fmt($attempt->score) }}</div>
            <div class="mt-2"><span class="badge cat-{{ $category['key'] }} px-3 py-1 text-sm">{{ $category['label'] }}</span></div>
        </div>
        <div class="rainbow-bar"></div>
        <dl class="grid grid-cols-2 gap-3 p-4 text-sm">
            <div><dt class="text-xs text-slate-500">Benar</dt><dd class="font-bold">{{ $attempt->correct_count }} dari {{ $attempt->total_questions }} soal</dd></div>
            <div><dt class="text-xs text-slate-500">Lama mengerjakan</dt><dd class="font-bold">{{ $dur !== null ? $dur.' menit' : '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Dikumpulkan</dt><dd class="font-bold">{{ $attempt->submitted_at?->translatedFormat('d M Y H:i') }}</dd></div>
            <div><dt class="text-xs text-slate-500">Cara</dt><dd class="font-bold">{{ $attempt->submit_reason === 'timeout' ? 'Otomatis (waktu habis)' : 'Dikumpulkan siswa' }}</dd></div>
        </dl>
    </div>

    <div class="card card-pad lg:col-span-2">
        <h2 class="mb-3 font-extrabold">Capaian per Sub Materi</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Materi</th><th>Sub Materi</th><th class="text-center">Benar</th><th class="w-40">Nilai</th><th>Kategori</th></tr></thead>
                <tbody>
                @foreach($breakdown as $b)
                    <tr>
                        <td class="text-slate-600">{{ $b['topic'] }}</td>
                        <td class="font-semibold">{{ $b['subtopic'] }}</td>
                        <td class="text-center tabular-nums">{{ $b['correct'] }}/{{ $b['total'] }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ ['istimewa' => 'bg-green-500', 'baik' => 'bg-brand-500', 'memadai' => 'bg-k-yellow', 'kurang' => 'bg-k-red'][$b['category']['key']] }}" style="width: {{ $b['score'] }}%"></div></div>
                                <span class="w-12 text-right font-bold tabular-nums">{{ $S::fmt($b['score']) }}</span>
                            </div>
                        </td>
                        <td><span class="badge cat-{{ $b['category']['key'] }}">{{ $b['category']['label'] }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-500">Kategori: Istimewa ≥ 85 · Baik 70–84,99 · Memadai 55–69,99 · Kurang &lt; 55</p>
    </div>
</div>

<div class="mt-4 rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm text-slate-700">
    <b class="text-brand-800">Catatan metode penilaian.</b> {{ $S::IRT_NOTE }}
</div>

<section class="mt-6">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-extrabold">Pembahasan</h2>
        @if($staffView && $package->isTryout() && ! $package->explanation_released)
            <span class="badge badge-yellow">Belum dibuka untuk siswa · tampil karena Anda staf</span>
        @endif
    </div>
    @if($review->isEmpty())
        <div class="card card-pad text-center text-sm text-slate-600">Pembahasan Try Out ini belum dibuka. Tentor akan membukanya sesuai jadwal bimbel.</div>
    @else
        <div class="mb-3 flex flex-wrap gap-1.5">
            @foreach($review as $r)
                <a href="#soal-{{ $r['no'] }}" class="flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold {{ $r['correct'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $r['no'] }}</a>
            @endforeach
        </div>
        <div class="space-y-4">
            @foreach($review as $r)
                @php($q = $r['question'])
                <article id="soal-{{ $r['no'] }}" class="card card-pad scroll-mt-24">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="text-sm font-extrabold">Soal {{ $r['no'] }}</span>
                        <span class="badge {{ $r['correct'] ? 'badge-green' : 'badge-red' }}">{{ $r['correct'] ? 'Benar' : ($r['answer'] ? 'Salah' : 'Tidak dijawab') }}</span>
                        <span class="badge badge-gray">{{ $q->typeLabel() }}</span>
                        <span class="text-xs text-slate-500">{{ $q->subtopic->topic->name }} › {{ $q->subtopic->name }}</span>
                    </div>
                    @if($q->stimulus)
                        <details class="mb-3 rounded-lg border border-brand-200 bg-brand-50/60">
                            <summary class="cursor-pointer px-4 py-2 text-sm font-semibold text-brand-800">Bacaan: {{ $q->stimulus->title }}</summary>
                            <div class="rich px-4 pb-4">{!! $q->stimulus->content !!}</div>
                        </details>
                    @endif
                    @include('partials.question-view', ['question' => $q, 'answer' => $r['answer'] ?? [], 'showKey' => true])
                    <div class="mt-4 rounded-lg bg-slate-50 p-4">
                        <div class="mb-1 text-xs font-bold tracking-wide text-slate-500 uppercase">Pembahasan</div>
                        @if($q->explanation)<div class="rich">{!! $q->explanation !!}</div>@else<p class="text-sm text-slate-500">Belum ada pembahasan tertulis untuk soal ini.</p>@endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

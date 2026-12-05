<?php

namespace App\Http\Controllers\Staff;

use App\Exports\SheetExport;
use App\Exports\WorkbookExport;
use App\Http\Controllers\Controller;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\Stimulus;
use App\Models\Subject;
use App\Models\Subtopic;
use App\Models\Topic;
use App\Support\Html;
use App\Support\SheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class QuestionController extends Controller
{
    /** Soal Baru: belum dipakai di paket mana pun. */
    public function index(Request $request)
    {
        return $this->listing($request, false);
    }

    /** Soal Terpakai: sudah masuk ke minimal satu paket. */
    public function used(Request $request)
    {
        return $this->listing($request, true);
    }

    private function listing(Request $request, bool $used)
    {
        $questions = Question::with(['subject', 'subtopic.topic', 'stimulus', 'creator', 'packages:id,title'])->withCount('packages')
            ->when($used, fn ($q) => $q->whereHas('packages'), fn ($q) => $q->whereDoesntHave('packages'))
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->subject_id, fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->subtopic_id, fn ($q, $s) => $q->where('subtopic_id', $s))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->q, fn ($q, $s) => $q->where('body', 'like', "%$s%"))
            ->latest('id')->paginate(25)->withQueryString();

        return view('staff.questions.index', [
            'questions' => $questions,
            'used' => $used,
            'counts' => ['baru' => Question::whereDoesntHave('packages')->count(), 'terpakai' => Question::whereHas('packages')->count()],
            'subjects' => Subject::orderBy('sort')->get(),
            'matrix' => $this->matrix(),
        ]);
    }

    public function show(Question $question)
    {
        $question->load('options', 'stimulus', 'subtopic.topic', 'subject', 'creator');

        return view('staff.questions.show', compact('question'));
    }

    public function create(Request $request)
    {
        $q = new Question([
            'jenjang' => in_array($request->jenjang, ['SD', 'SMP'], true) ? $request->jenjang : null,
            'subject_id' => $request->subject_id,
            'type' => 'pg',
            'stimulus_id' => $request->stimulus_id,
        ]);
        if ($q->stimulus_id && $st = Stimulus::find($q->stimulus_id)) {
            $q->jenjang = $st->jenjang;
            $q->subject_id = $st->subject_id;
            $q->stimulus_order = (int) $st->questions()->max('stimulus_order') + 1;
        }

        return $this->form($q);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $q = DB::transaction(function () use ($data, $request) {
            $q = Question::create($data['question'] + ['created_by' => $request->user()->id]);
            $this->syncOptions($q, $data['options']);

            return $q;
        });

        if ($request->input('after') === 'new') {
            return redirect()->route('questions.create', ['jenjang' => $q->jenjang, 'subject_id' => $q->subject_id, 'stimulus_id' => $q->stimulus_id])
                ->with('ok', 'Soal disimpan. Silakan tulis soal berikutnya.');
        }

        return redirect()->route('questions.show', $q)->with('ok', 'Soal disimpan.');
    }

    public function edit(Question $question)
    {
        $question->load('options');

        return $this->form($question);
    }

    public function update(Request $request, Question $question)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($question, $data) {
            $question->update($data['question']);
            $this->syncOptions($question, $data['options']);
        });

        return redirect()->route('questions.show', $question)->with('ok', 'Soal diperbarui. Perubahan berlaku untuk sesi ujian berikutnya.');
    }

    public function destroy(Question $question)
    {
        if (AttemptAnswer::where('question_id', $question->id)->exists()) {
            return back()->with('warn', 'Soal ini sudah pernah dikerjakan siswa, jadi tidak dihapus agar riwayat nilai tetap utuh. Keluarkan saja dari paket.');
        }
        $question->delete();

        return redirect()->route('questions.index')->with('ok', 'Soal dihapus.');
    }

    /* ------------------------------------------------------------------ */

    private function form(Question $question)
    {
        $opts = $question->exists
            ? $question->options->map(fn ($o) => ['id' => $o->id, 'content' => $o->content, 'correct' => $o->is_correct, 'cat' => $o->correct_category])->values()
            : collect(range(1, 4))->map(fn () => ['id' => null, 'content' => '', 'correct' => false, 'cat' => null]);

        $old = old('options');
        if (is_array($old)) {
            $opts = collect($old)->map(fn ($o) => [
                'id' => $o['id'] ?? null, 'content' => $o['content'] ?? '', 'correct' => ! empty($o['correct']),
                'cat' => isset($o['cat']) && $o['cat'] !== '' ? (int) $o['cat'] : null,
            ])->values();
        }

        return view('staff.questions.form', [
            'question' => $question,
            'subjects' => Subject::orderBy('sort')->get(),
            'matrix' => $this->matrix(),
            'stimuli' => Stimulus::orderBy('title')->get(['id', 'title', 'code', 'jenjang', 'subject_id']),
            'opts' => $opts,
            'labels' => old('labels', $question->category_labels ?: ['Benar', 'Salah']),
        ]);
    }

    /** Matriks untuk dropdown bertingkat: [{id, jenjang, subject_id, label}] */
    private function matrix()
    {
        return Subtopic::with('topic')->get()->sortBy(fn ($s) => sprintf('%05d-%05d-%05d', $s->topic->sort, $s->topic_id, $s->sort))
            ->map(fn ($s) => [
                'id' => $s->id, 'jenjang' => $s->topic->jenjang, 'subject_id' => $s->topic->subject_id,
                'topic' => $s->topic->name, 'label' => $s->topic->name.' › '.$s->name,
            ])->values();
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'jenjang' => ['required', Rule::in(['SD', 'SMP'])],
            'subject_id' => ['required', 'exists:subjects,id'],
            'subtopic_id' => ['required', 'exists:subtopics,id'],
            'type' => ['required', Rule::in(array_keys(Question::TYPES))],
            'stimulus_id' => ['nullable', 'exists:stimuli,id'],
            'stimulus_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'body' => ['required', 'string'],
            'explanation' => ['nullable', 'string'],
            'options' => ['required', 'array', 'min:1', 'max:10'],
            'options.*.content' => ['nullable', 'string'],
            'labels' => ['nullable', 'array', 'max:5'],
            'labels.*' => ['nullable', 'string', 'max:40'],
        ], [], ['subtopic_id' => 'Sub Materi', 'subject_id' => 'mata uji', 'body' => 'pertanyaan']);

        $type = $request->type;
        $sub = Subtopic::with('topic')->find($request->subtopic_id);
        $fail = fn ($k, $m) => throw ValidationException::withMessages([$k => $m]);

        if ($sub->topic->jenjang !== $request->jenjang || $sub->topic->subject_id != $request->subject_id) {
            $fail('subtopic_id', 'Sub Materi tidak sesuai dengan jenjang dan mata uji yang dipilih.');
        }
        if ($request->stimulus_id) {
            $st = Stimulus::find($request->stimulus_id);
            if ($st->jenjang !== $request->jenjang || $st->subject_id != $request->subject_id) {
                $fail('stimulus_id', 'Stimulus harus dari jenjang dan mata uji yang sama.');
            }
        }
        $body = Html::clean($request->body);
        if ($body === null || Html::isBlank($body)) {
            $fail('body', 'Pertanyaan wajib diisi.');
        }

        $labels = [];
        if ($type === 'kategori') {
            $labels = collect($request->labels ?? [])->map(fn ($l) => trim((string) $l))->filter()->values()->all();
            if (count($labels) < 2) {
                $fail('labels', 'PGK Kategori butuh minimal 2 label respons, mis. Benar dan Salah.');
            }
        }

        $options = [];
        foreach (array_values($request->options) as $i => $o) {
            $content = Html::clean($o['content'] ?? '');
            if ($content === null || Html::isBlank($content)) {
                continue; // baris kosong diabaikan
            }
            $options[] = [
                'id' => isset($o['id']) && $o['id'] !== '' ? (int) $o['id'] : null,
                'content' => $content,
                'is_correct' => $type !== 'kategori' && ! empty($o['correct']),
                'correct_category' => $type === 'kategori' && isset($o['cat']) && $o['cat'] !== '' ? (int) $o['cat'] : null,
            ];
        }

        $correct = collect($options)->where('is_correct', true)->count();
        if ($type === 'pg') {
            if (count($options) < 2) $fail('options', 'Soal PG butuh minimal 2 opsi jawaban.');
            if ($correct !== 1) $fail('options', 'Soal PG harus punya tepat 1 jawaban benar.');
        }
        if ($type === 'mcma') {
            if (count($options) < 3) $fail('options', 'Soal PGK MCMA butuh minimal 3 opsi jawaban.');
            if ($correct < 2) $fail('options', 'Soal PGK MCMA harus punya lebih dari satu jawaban benar.');
        }
        if ($type === 'kategori') {
            if (count($options) < 1) $fail('options', 'PGK Kategori butuh minimal 1 pernyataan.');
            foreach ($options as $n => $o) {
                if ($o['correct_category'] === null || $o['correct_category'] >= count($labels)) {
                    $fail('options', 'Setiap pernyataan PGK Kategori harus punya kunci jawaban (pernyataan ke-'.($n + 1).').');
                }
            }
        }

        return [
            'question' => [
                'jenjang' => $request->jenjang,
                'subject_id' => (int) $request->subject_id,
                'subtopic_id' => (int) $request->subtopic_id,
                'type' => $type,
                'stimulus_id' => $request->stimulus_id ?: null,
                'stimulus_order' => (int) $request->stimulus_order,
                'body' => $body,
                'explanation' => Html::clean($request->explanation),
                'category_labels' => $type === 'kategori' ? $labels : null,
            ],
            'options' => $options,
        ];
    }

    /** Update opsi tanpa mengganti id lama (jawaban siswa merujuk ke id opsi). */
    private function syncOptions(Question $q, array $options): void
    {
        $existing = $q->options()->get()->keyBy('id');
        $keep = [];
        foreach ($options as $i => $o) {
            $payload = ['sort' => $i + 1, 'content' => $o['content'], 'is_correct' => $o['is_correct'], 'correct_category' => $o['correct_category']];
            if ($o['id'] && $existing->has($o['id'])) {
                $existing[$o['id']]->update($payload);
                $keep[] = $o['id'];
            } else {
                $keep[] = $q->options()->create($payload)->id;
            }
        }
        $q->options()->whereNotIn('id', $keep)->delete();
    }

    /* ---------------- Import Excel ---------------- */

    public function importForm()
    {
        return view('staff.questions.import', ['subjects' => Subject::orderBy('sort')->get()]);
    }

    public function template()
    {
        $soalHead = ['jenjang', 'mata_uji', 'materi', 'sub_materi', 'tipe', 'kode_stimulus', 'urutan_dalam_stimulus', 'pertanyaan',
            'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'opsi_f', 'kunci', 'label_kategori', 'pembahasan'];
        $soal = [
            ['SD', 'MAT', 'Bilangan', 'Pecahan', 'PG', '', '', 'Hasil dari $\\frac{1}{2} + \\frac{1}{4}$ adalah ...', '$\\frac{1}{4}$', '$\\frac{2}{6}$', '$\\frac{3}{4}$', '$1$', '', '', 'C', '', 'Samakan penyebut: $\\frac{2}{4}+\\frac{1}{4}=\\frac{3}{4}$.'],
            ['SD', 'MAT', 'Bilangan', 'KPK dan FPB', 'MCMA', '', '', 'Pilih semua bilangan prima.', '2', '4', '5', '9', '11', '', 'A,C,E', '', '2, 5, dan 11 hanya habis dibagi 1 dan dirinya sendiri.'],
            ['SD', 'BIND', 'Teks Informasi', 'Memahami isi teks', 'KATEGORI', 'CONTOH-STIM-1', '1', 'Tentukan apakah pernyataan berikut sesuai dengan teks.', 'Kucing termasuk hewan mamalia.', 'Kucing bertelur.', '', '', '', '', '1,2', 'Sesuai;Tidak Sesuai', 'Kucing mamalia dan melahirkan.'],
        ];
        $stimHead = ['kode_stimulus', 'jenjang', 'mata_uji', 'judul', 'isi'];
        $stim = [['CONTOH-STIM-1', 'SD', 'BIND', 'Teks tentang kucing', "Kucing adalah hewan mamalia yang menyusui anaknya.\n\nKucing melahirkan, tidak bertelur."]];
        $guideHead = ['kolom', 'keterangan'];
        $guide = [
            ['jenjang', 'SD atau SMP'],
            ['mata_uji', 'Kode mata uji: '.Subject::orderBy('sort')->get()->map(fn ($s) => $s->code.' = '.$s->name)->implode('; ')],
            ['materi / sub_materi', 'Harus sama persis dengan nama di menu Matriks Asesmen'],
            ['tipe', 'PG, MCMA, atau KATEGORI'],
            ['kode_stimulus', 'Kosongkan untuk soal tunggal. Isi kode dari sheet Stimulus untuk soal grup'],
            ['pertanyaan / opsi / pembahasan', 'Teks biasa. Rumus ditulis LaTeX di antara tanda $, mis. $\\frac{1}{2}$. Baris kosong = paragraf baru. Gambar ditambahkan lewat editor setelah import'],
            ['opsi_a ... opsi_f', 'PG/MCMA: pilihan jawaban. KATEGORI: tiap kolom adalah satu pernyataan'],
            ['kunci', 'PG: satu huruf (C). MCMA: beberapa huruf dipisah koma (A,C,E). KATEGORI: nomor label untuk tiap pernyataan berurutan, dipisah koma (1,2 = pernyataan A label ke-1, pernyataan B label ke-2)'],
            ['label_kategori', 'Khusus KATEGORI, dipisah titik koma. Default: Benar;Salah'],
        ];

        return Excel::download(new WorkbookExport([
            new SheetExport('Soal', $soalHead, $soal),
            new SheetExport('Stimulus', $stimHead, $stim),
            new SheetExport('Petunjuk', $guideHead, $guide),
        ]), 'template-import-soal.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240']]);
        $sheets = SheetReader::read($request->file('file'));
        $soal = $sheets['soal'] ?? null;
        if ($soal === null) {
            return back()->with('warn', 'Sheet "Soal" tidak ditemukan. Gunakan template dari tombol unduh.');
        }
        $stimRows = $sheets['stimulus'] ?? [];
        $subjects = Subject::all()->keyBy(fn ($s) => strtoupper($s->code));
        $errors = [];
        $by = $request->user()->id;

        // Validasi & siapkan stimulus
        $newStim = [];
        foreach ($stimRows as $r) {
            $code = $r['kode_stimulus'] ?? '';
            if ($code === '') continue;
            $subj = $subjects[strtoupper($r['mata_uji'] ?? '')] ?? null;
            $jj = strtoupper($r['jenjang'] ?? '');
            if (! $subj || ! in_array($jj, ['SD', 'SMP'], true) || ($r['isi'] ?? '') === '') {
                $errors[] = "Stimulus baris {$r['__line']}: jenjang, mata_uji, dan isi wajib valid.";
                continue;
            }
            $newStim[$code] = ['code' => $code, 'jenjang' => $jj, 'subject_id' => $subj->id, 'title' => $r['judul'] ?: $code, 'content' => Html::fromPlain($r['isi']), 'created_by' => $by];
        }

        $topics = Topic::with('subtopics')->get();
        $prepared = [];
        foreach ($soal as $r) {
            $line = $r['__line'];
            $jj = strtoupper($r['jenjang'] ?? '');
            $subj = $subjects[strtoupper($r['mata_uji'] ?? '')] ?? null;
            $type = ['PG' => 'pg', 'MCMA' => 'mcma', 'KATEGORI' => 'kategori'][strtoupper($r['tipe'] ?? '')] ?? null;
            if (! in_array($jj, ['SD', 'SMP'], true) || ! $subj || ! $type) {
                $errors[] = "Soal baris $line: jenjang, mata_uji, atau tipe tidak valid.";
                continue;
            }
            $topic = $topics->first(fn ($t) => $t->jenjang === $jj && $t->subject_id === $subj->id && Str::lower($t->name) === Str::lower($r['materi'] ?? ''));
            $st = $topic?->subtopics->first(fn ($s) => Str::lower($s->name) === Str::lower($r['sub_materi'] ?? ''));
            if (! $st) {
                $errors[] = "Soal baris $line: Materi \"{$r['materi']}\" / Sub Materi \"{$r['sub_materi']}\" tidak ada di Matriks $jj.";
                continue;
            }
            if (($r['pertanyaan'] ?? '') === '') {
                $errors[] = "Soal baris $line: pertanyaan kosong.";
                continue;
            }
            $stimCode = $r['kode_stimulus'] ?? '';
            if ($stimCode !== '' && ! isset($newStim[$stimCode]) && ! Stimulus::where('code', $stimCode)->exists()) {
                $errors[] = "Soal baris $line: kode_stimulus \"$stimCode\" tidak ditemukan.";
                continue;
            }
            $opts = [];
            foreach (range('a', 'j') as $letter) {
                $v = $r['opsi_'.$letter] ?? '';
                if ($v !== '') $opts[strtoupper($letter)] = $v;
            }
            $keys = array_values(array_filter(array_map('trim', preg_split('/[,;]/', strtoupper($r['kunci'] ?? '')))));
            $labels = $type === 'kategori' ? array_values(array_filter(array_map('trim', explode(';', $r['label_kategori'] ?: 'Benar;Salah')))) : null;

            $options = [];
            $i = 0;
            foreach ($opts as $letter => $text) {
                $options[] = [
                    'content' => Html::fromPlain($text),
                    'is_correct' => $type !== 'kategori' && in_array($letter, $keys, true),
                    'correct_category' => $type === 'kategori' && isset($keys[$i]) && ctype_digit($keys[$i]) ? ((int) $keys[$i]) - 1 : null,
                ];
                $i++;
            }
            $nc = collect($options)->where('is_correct', true)->count();
            if ($type === 'pg' && (count($options) < 2 || $nc !== 1)) { $errors[] = "Soal baris $line: PG butuh ≥2 opsi dan tepat 1 kunci."; continue; }
            if ($type === 'mcma' && (count($options) < 3 || $nc < 2)) { $errors[] = "Soal baris $line: MCMA butuh ≥3 opsi dan ≥2 kunci."; continue; }
            if ($type === 'kategori') {
                if (count($labels) < 2 || ! $options || collect($options)->contains(fn ($o) => $o['correct_category'] === null || $o['correct_category'] < 0 || $o['correct_category'] >= count($labels))) {
                    $errors[] = "Soal baris $line: kunci KATEGORI harus berisi nomor label (1–".count($labels ?? [])."), satu untuk tiap pernyataan.";
                    continue;
                }
            }
            $prepared[] = [
                'q' => ['jenjang' => $jj, 'subject_id' => $subj->id, 'subtopic_id' => $st->id, 'type' => $type,
                    'stimulus_order' => (int) ($r['urutan_dalam_stimulus'] ?? 0), 'body' => Html::fromPlain($r['pertanyaan']),
                    'explanation' => Html::fromPlain($r['pembahasan'] ?? ''), 'category_labels' => $labels, 'created_by' => $by],
                'stim' => $stimCode,
                'options' => $options,
            ];
        }

        if ($errors) {
            return back()->with('import_errors', $errors)->with('warn', 'Import dibatalkan; tidak ada soal yang disimpan. Perbaiki baris di bawah lalu unggah ulang.');
        }
        if (! $prepared) {
            return back()->with('warn', 'Tidak ada baris soal yang terbaca.');
        }

        DB::transaction(function () use ($newStim, $prepared) {
            $stimIds = [];
            foreach ($newStim as $code => $s) {
                $stimIds[$code] = Stimulus::updateOrCreate(['code' => $code], $s)->id;
            }
            foreach ($prepared as $p) {
                $q = $p['q'];
                if ($p['stim'] !== '') {
                    $q['stimulus_id'] = $stimIds[$p['stim']] ?? Stimulus::where('code', $p['stim'])->value('id');
                }
                $question = Question::create($q);
                foreach ($p['options'] as $i => $o) {
                    $question->options()->create($o + ['sort' => $i + 1]);
                }
            }
        });

        return redirect()->route('questions.index')->with('ok', count($prepared).' soal dan '.count($newStim).' stimulus berhasil diimpor.');
    }
}

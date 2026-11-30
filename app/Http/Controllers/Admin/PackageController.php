<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $packages = Package::with('subject')
            ->withCount(['questions', 'students', 'attempts as submitted_count' => fn ($q) => $q->where('status', 'submitted')])
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->mode, fn ($q, $m) => $q->where('mode', $m))
            ->latest()->paginate(20)->withQueryString();

        return view('staff.packages.index', compact('packages'));
    }

    public function create()
    {
        return $this->form(new Package([
            'jenjang' => 'SD', 'mode' => 'tryout', 'duration_minutes' => 75, 'target_questions' => 30,
            'use_timer' => true, 'is_published' => false,
        ]));
    }

    public function store(Request $request)
    {
        [$data, $subs] = $this->validated($request);
        $p = DB::transaction(function () use ($data, $subs, $request) {
            $p = Package::create($data + ['created_by' => $request->user()->id]);
            $p->subtopics()->sync($subs);

            return $p;
        });

        return redirect()->route('packages.questions', $p)->with('ok', 'Paket dibuat. Langkah berikutnya: pilih soal.');
    }

    public function edit(Package $package)
    {
        return $this->form($package);
    }

    public function update(Request $request, Package $package)
    {
        [$data, $subs] = $this->validated($request, $package);
        DB::transaction(function () use ($package, $data, $subs) {
            $package->update($data);
            $package->subtopics()->sync($subs);
            // Soal yang Sub Materinya tidak lagi diujikan dikeluarkan dari paket
            $remove = $package->questions()->whereNotIn('subtopic_id', $subs)->pluck('questions.id');
            if ($remove->count()) {
                $package->questions()->detach($remove);
            }
        });

        return redirect()->route('packages.index')->with('ok', 'Paket diperbarui.');
    }

    public function destroy(Package $package)
    {
        if ($package->attempts()->exists()) {
            return back()->with('warn', 'Paket sudah dikerjakan siswa sehingga tidak dihapus. Nonaktifkan saja (hapus centang "Terbit").');
        }
        $package->delete();

        return redirect()->route('packages.index')->with('ok', 'Paket dihapus.');
    }

    private function form(Package $package)
    {
        $topics = Topic::with('subtopics')->orderBy('sort')->get()
            ->map(fn ($t) => ['id' => $t->id, 'jenjang' => $t->jenjang, 'subject_id' => $t->subject_id, 'name' => $t->name,
                'subs' => $t->subtopics->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()])->values();

        return view('staff.packages.form', [
            'package' => $package,
            'subjects' => Subject::orderBy('sort')->get(),
            'topics' => $topics,
            'selected' => old('subtopics', $package->exists ? $package->subtopics()->pluck('subtopics.id')->all() : []),
        ]);
    }

    private function validated(Request $request, ?Package $package = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'jenjang' => ['required', Rule::in(['SD', 'SMP'])],
            'subject_id' => ['required', 'exists:subjects,id'],
            'mode' => ['required', Rule::in(array_keys(Package::MODES))],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'target_questions' => ['required', 'integer', 'min:1', 'max:200'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'subtopics' => ['required', 'array', 'min:1'],
            'subtopics.*' => ['integer', 'exists:subtopics,id'],
        ], ['subtopics.required' => 'Pilih minimal satu Sub Materi yang diujikan.', 'ends_at.after' => 'Waktu tutup harus setelah waktu buka.'],
            ['title' => 'judul', 'duration_minutes' => 'durasi', 'target_questions' => 'jumlah soal']);

        if ($package && $package->attempts()->exists() && ($data['jenjang'] !== $package->jenjang || (int) $data['subject_id'] !== $package->subject_id)) {
            abort(422, 'Jenjang/mata uji tidak bisa diubah karena paket sudah dikerjakan siswa.');
        }
        $subs = $data['subtopics'];
        unset($data['subtopics']);
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');
        $data['use_timer'] = $data['mode'] === 'tryout' ? true : $request->boolean('use_timer');
        $data['is_published'] = $request->boolean('is_published');

        // Pastikan Sub Materi sesuai jenjang & mata uji
        $valid = Topic::where('jenjang', $data['jenjang'])->where('subject_id', $data['subject_id'])
            ->with('subtopics:id,topic_id')->get()->flatMap->subtopics->pluck('id')->all();
        $subs = array_values(array_intersect(array_map('intval', $subs), $valid));
        abort_if(! $subs, 422, 'Sub Materi tidak sesuai jenjang/mata uji.');

        return [$data, $subs];
    }

    /* ---------------- Pilih soal ---------------- */

    public function questions(Package $package)
    {
        $subIds = $package->subtopics()->pluck('subtopics.id');
        $selected = $package->questions()->pluck('questions.id')->all();
        $bank = Question::with(['subtopic.topic', 'stimulus'])
            ->where('jenjang', $package->jenjang)->where('subject_id', $package->subject_id)
            ->whereIn('subtopic_id', $subIds)
            ->orderBy('subtopic_id')->orderBy('stimulus_id')->orderBy('stimulus_order')->orderBy('id')
            ->get();

        // Kelompokkan menjadi blok: soal tunggal / satu stimulus
        $blocks = $bank->groupBy(fn ($q) => $q->stimulus_id ? 's'.$q->stimulus_id : 'q'.$q->id)
            ->map(fn ($qs, $key) => [
                'key' => $key,
                'stimulus' => $qs->first()->stimulus,
                'questions' => $qs->values(),
                'ids' => $qs->pluck('id')->values(),
            ])->values();

        return view('staff.packages.questions', compact('package', 'blocks', 'selected'));
    }

    public function syncQuestions(Request $request, Package $package)
    {
        $ids = collect($request->input('questions', []))->map(fn ($v) => (int) $v)->unique();
        $allowed = Question::where('jenjang', $package->jenjang)->where('subject_id', $package->subject_id)
            ->whereIn('subtopic_id', $package->subtopics()->pluck('subtopics.id'))
            ->whereIn('id', $ids)->orderBy('subtopic_id')->orderBy('stimulus_id')->orderBy('stimulus_order')->orderBy('id')->pluck('id');
        $package->questions()->sync($allowed->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i + 1]])->all());

        $msg = $allowed->count().' soal tersimpan di paket.';
        if ($allowed->count() !== $package->target_questions) {
            $msg .= ' Catatan: target paket '.$package->target_questions.' soal.';
        }

        return redirect()->route('packages.students', $package)->with('ok', $msg.' Langkah berikutnya: pilih peserta.');
    }

    /* ---------------- Peserta ---------------- */

    public function students(Package $package)
    {
        $students = User::where('role', 'siswa')->where('jenjang', $package->jenjang)->where('is_active', true)
            ->orderBy('kelas')->orderBy('name')->get();
        $assigned = $package->students()->pluck('users.id')->all();

        return view('staff.packages.students', compact('package', 'students', 'assigned'));
    }

    public function syncStudents(Request $request, Package $package)
    {
        $ids = User::where('role', 'siswa')->where('jenjang', $package->jenjang)
            ->whereIn('id', (array) $request->input('students', []))->pluck('id');
        $existing = $package->students()->pluck('users.id');
        // Tanggal assign lama dipertahankan; hanya peserta baru yang mendapat tanggal sekarang
        $package->students()->detach($existing->diff($ids)->values()->all());
        $package->students()->attach($ids->diff($existing)->mapWithKeys(fn ($id) => [$id => ['assigned_at' => now()]])->all());

        return redirect()->route('packages.index')->with('ok', $ids->count().' siswa terdaftar di paket "'.$package->title.'".');
    }

    /* ---------------- Pembahasan ---------------- */

    public function toggleExplanation(Package $package)
    {
        $package->update(['explanation_released' => ! $package->explanation_released]);

        return back()->with('ok', $package->explanation_released ? 'Pembahasan dibuka untuk siswa.' : 'Pembahasan ditutup kembali.');
    }
}

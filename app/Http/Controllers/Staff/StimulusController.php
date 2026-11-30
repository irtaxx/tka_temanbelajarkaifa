<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Stimulus;
use App\Models\Subject;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StimulusController extends Controller
{
    public function index(Request $request)
    {
        $stimuli = Stimulus::with('subject')->withCount('questions')
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->subject_id, fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->latest()->paginate(20)->withQueryString();

        return view('staff.stimuli.index', ['stimuli' => $stimuli, 'subjects' => Subject::orderBy('sort')->get()]);
    }

    public function create()
    {
        return view('staff.stimuli.form', ['stimulus' => new Stimulus(['jenjang' => 'SD']), 'subjects' => Subject::orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $s = Stimulus::create($data);

        return redirect()->route('stimuli.edit', $s)->with('ok', 'Stimulus disimpan. Sekarang tambahkan butir soal untuk stimulus ini.');
    }

    public function edit(Stimulus $stimulus)
    {
        $stimulus->load('questions.subtopic.topic');

        return view('staff.stimuli.form', ['stimulus' => $stimulus, 'subjects' => Subject::orderBy('sort')->get()]);
    }

    public function update(Request $request, Stimulus $stimulus)
    {
        $data = $this->validated($request, $stimulus);
        if ($stimulus->questions()->exists() && ($data['jenjang'] !== $stimulus->jenjang || (int) $data['subject_id'] !== $stimulus->subject_id)) {
            return back()->withInput()->with('warn', 'Jenjang/mata uji tidak bisa diubah karena stimulus sudah dipakai soal.');
        }
        $stimulus->update($data);

        return back()->with('ok', 'Stimulus diperbarui.');
    }

    public function destroy(Stimulus $stimulus)
    {
        if ($stimulus->questions()->exists()) {
            return back()->with('warn', 'Stimulus masih dipakai '.$stimulus->questions()->count().' soal. Lepas atau hapus soalnya dulu.');
        }
        $stimulus->delete();

        return redirect()->route('stimuli.index')->with('ok', 'Stimulus dihapus.');
    }

    private function validated(Request $request, ?Stimulus $s = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'alpha_dash', 'max:40', Rule::unique('stimuli')->ignore($s?->id)],
            'title' => ['required', 'string', 'max:200'],
            'jenjang' => ['required', Rule::in(['SD', 'SMP'])],
            'subject_id' => ['required', 'exists:subjects,id'],
            'content' => ['required', 'string'],
        ], [], ['code' => 'kode', 'title' => 'judul', 'content' => 'isi stimulus', 'subject_id' => 'mata uji']);
        $data['content'] = Html::clean($data['content']);
        abort_if($data['content'] === null, 422, 'Isi stimulus kosong.');
        $data['code'] = $data['code'] ?: null;

        return $data;
    }
}

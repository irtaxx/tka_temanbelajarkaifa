<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Subtopic;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MatrixController extends Controller
{
    public function index(Request $request)
    {
        $jenjang = in_array($request->jenjang, ['SD', 'SMP'], true) ? $request->jenjang : 'SD';
        $subjects = Subject::orderBy('sort')->get();
        $topics = Topic::with(['subtopics' => fn ($q) => $q->withCount('questions')])
            ->where('jenjang', $jenjang)->orderBy('sort')->orderBy('id')->get()->groupBy('subject_id');

        return view('admin.matrix', compact('jenjang', 'subjects', 'topics'));
    }

    public function storeTopic(Request $request)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'jenjang' => ['required', Rule::in(['SD', 'SMP'])],
            'name' => ['required', 'string', 'max:150'],
        ]);
        $data['sort'] = (int) Topic::where('subject_id', $data['subject_id'])->where('jenjang', $data['jenjang'])->max('sort') + 1;
        Topic::create($data);

        return back()->with('ok', 'Materi ditambahkan.');
    }

    public function updateTopic(Request $request, Topic $topic)
    {
        $topic->update($request->validate(['name' => ['required', 'string', 'max:150'], 'sort' => ['nullable', 'integer', 'min:0']]));

        return back()->with('ok', 'Materi diperbarui.');
    }

    public function destroyTopic(Topic $topic)
    {
        if ($topic->subtopics()->whereHas('questions')->exists()) {
            return back()->with('warn', 'Materi tidak bisa dihapus karena masih ada soal di salah satu Sub Materinya.');
        }
        $topic->delete();

        return back()->with('ok', 'Materi dihapus.');
    }

    public function storeSubtopic(Request $request, Topic $topic)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150']]);
        $topic->subtopics()->create(['name' => $data['name'], 'sort' => (int) $topic->subtopics()->max('sort') + 1]);

        return back()->with('ok', 'Sub Materi ditambahkan.');
    }

    public function updateSubtopic(Request $request, Subtopic $subtopic)
    {
        $subtopic->update($request->validate(['name' => ['required', 'string', 'max:150'], 'sort' => ['nullable', 'integer', 'min:0']]));

        return back()->with('ok', 'Sub Materi diperbarui.');
    }

    public function destroySubtopic(Subtopic $subtopic)
    {
        if ($subtopic->questions()->exists()) {
            return back()->with('warn', 'Sub Materi tidak bisa dihapus karena masih dipakai oleh soal. Pindahkan atau hapus soalnya dulu.');
        }
        $subtopic->delete();

        return back()->with('ok', 'Sub Materi dihapus.');
    }
}

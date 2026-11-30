<?php

namespace App\Http\Controllers\Staff;

use App\Exports\SheetExport;
use App\Exports\WorkbookExport;
use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Package;
use App\Services\AttemptService;
use App\Services\ReportService;
use App\Services\Scoring;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports, private AttemptService $attempts) {}

    public function package(Package $package)
    {
        $this->attempts->finalizeExpired();
        $package->load('subject')->loadCount(['questions', 'students']);
        $results = $this->reports->packageResults($package);
        $averages = $this->reports->subtopicAverages($results);
        $ongoing = $package->attempts()->where('status', 'ongoing')->with('user')->get();
        $notStarted = $package->students()->whereNotIn('users.id', $package->attempts()->pluck('user_id'))->orderBy('name')->get();
        $stats = [
            'avg' => $results->avg('score'),
            'max' => $results->max('score'),
            'min' => $results->min('score'),
            'n' => $results->count(),
        ];

        return view('staff.reports.package', compact('package', 'results', 'averages', 'ongoing', 'notStarted', 'stats'));
    }

    public function items(Package $package)
    {
        $package->load('subject');
        $results = $this->reports->packageResults($package);
        $items = $this->reports->itemAnalysis($package, $results);

        return view('staff.reports.items', compact('package', 'results', 'items'));
    }

    public function attempt(Attempt $attempt)
    {
        $attempt = $this->attempts->finalizeIfExpired($attempt);
        abort_if($attempt->isOngoing(), 404, 'Sesi masih berlangsung.');

        return view('student.result', $this->reports->attemptReport($attempt) + ['staffView' => true]);
    }

    public function attemptPdf(Attempt $attempt)
    {
        abort_unless($attempt->isSubmitted(), 404);

        return $this->reports->attemptPdf($attempt);
    }

    public function export(Package $package)
    {
        $package->load('subject');
        $results = $this->reports->packageResults($package);

        // Sheet 1: rekap nilai
        $rekap = $results->map(fn ($a) => [
            $a->rank, $a->user->name, $a->user->username, $a->user->kelas, $a->user->sekolah,
            $a->correct_count, $a->total_questions, (float) $a->score, Scoring::category($a->score)['label'],
            $a->submitted_at?->format('Y-m-d H:i'), $a->submit_reason === 'timeout' ? 'Waktu habis' : 'Manual',
        ])->all();

        // Sheet 2: nilai per Sub Materi per siswa (kolom dinamis)
        $subs = collect();
        $perStudent = [];
        foreach ($results as $a) {
            $bd = $this->attempts->subtopicBreakdown($a);
            foreach ($bd as $b) {
                $subs[$b['subtopic_id']] = $b['topic'].' › '.$b['subtopic'];
            }
            $perStudent[] = [$a, $bd->keyBy('subtopic_id')];
        }
        $subRows = collect($perStudent)->map(function ($pair) use ($subs) {
            [$a, $bd] = $pair;
            $row = [$a->user->name, $a->user->kelas, (float) $a->score];
            foreach ($subs as $id => $label) {
                $row[] = isset($bd[$id]) ? (float) $bd[$id]['score'] : null;
            }

            return $row;
        })->all();

        // Sheet 3: rata-rata Sub Materi
        $avgRows = $this->reports->subtopicAverages($results)->map(fn ($r) => [
            $r['topic'], $r['subtopic'], $r['correct'], $r['total'], (float) $r['score'], $r['category']['label'],
        ])->all();

        // Sheet 4: analisis butir
        $itemRows = $this->reports->itemAnalysis($package, $results)->map(fn ($it, $i) => [
            $i + 1, $it['question']->id, $it['question']->typeLabel(), $it['question']->subtopic->name, $it['question']->plainExcerpt(80),
            $it['correct'], $it['p'] !== null ? round($it['p'], 2) : null, $it['p_label'], $it['d'], $it['d_label'], $it['blank'],
        ])->all();

        $name = 'hasil-'.Str::slug($package->title).'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new WorkbookExport([
            new SheetExport('Rekap Nilai', ['Peringkat', 'Nama', 'Username', 'Kelas', 'Sekolah', 'Benar', 'Jumlah Soal', 'Nilai', 'Kategori', 'Dikumpulkan', 'Cara'], $rekap),
            new SheetExport('Nilai per Sub Materi', array_merge(['Nama', 'Kelas', 'Nilai Total'], $subs->values()->all()), $subRows),
            new SheetExport('Rata-rata Sub Materi', ['Materi', 'Sub Materi', 'Benar', 'Jumlah Jawaban', 'Nilai', 'Kategori'], $avgRows),
            new SheetExport('Analisis Butir', ['No', 'ID Soal', 'Tipe', 'Sub Materi', 'Cuplikan', 'Jumlah Benar', 'Tingkat Kesukaran (p)', 'Kategori p', 'Daya Pembeda (D)', 'Kategori D', 'Kosong'], $itemRows),
            new SheetExport('Catatan', ['Catatan'], [[Scoring::IRT_NOTE], ['Kategori capaian: Istimewa ≥ 85; Baik 70–84,99; Memadai 55–69,99; Kurang < 55.']]),
        ]), $name);
    }
}

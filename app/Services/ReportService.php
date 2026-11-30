<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Package;
use App\Models\Question;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(private AttemptService $attempts) {}

    /** Data lengkap satu sesi untuk halaman hasil & PDF. */
    public function attemptReport(Attempt $attempt): array
    {
        $attempt->loadMissing('package.subject', 'user');
        $package = $attempt->package;
        $breakdown = $this->attempts->subtopicBreakdown($attempt);
        $showExplanation = $package->explanationVisible();

        $review = collect();
        if ($showExplanation || request()->user()?->isStaff()) {
            $questions = Question::with(['options', 'stimulus', 'subtopic.topic'])->whereIn('id', $attempt->question_order)->get()->keyBy('id');
            $answers = $attempt->answers()->get()->keyBy('question_id');
            $review = collect($attempt->question_order)->map(fn ($qid, $i) => isset($questions[$qid]) ? [
                'no' => $i + 1,
                'question' => $questions[$qid],
                'answer' => $answers[$qid]->answer ?? null,
                'correct' => (bool) ($answers[$qid]->is_correct ?? false),
            ] : null)->filter()->values();
        }

        return [
            'attempt' => $attempt,
            'package' => $package,
            'breakdown' => $breakdown,
            'category' => Scoring::category($attempt->score),
            'review' => $review,
            'showExplanation' => $showExplanation,
        ];
    }

    public function attemptPdf(Attempt $attempt)
    {
        $data = $this->attemptReport($attempt);
        $logo = public_path('images/logo-kaifa.png');
        $data['logo'] = is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null;
        $name = 'rapor-'.str($attempt->user->username)->slug().'-'.str($attempt->package->title)->slug().'.pdf';

        return Pdf::loadView('pdf.attempt', $data)->setPaper('a4')->download($name);
    }

    /** Sesi terkumpul (percobaan pertama tiap siswa untuk Try Out; terbaik untuk Latihan) dengan peringkat. */
    public function packageResults(Package $package): Collection
    {
        $all = $package->attempts()->with('user')->where('status', 'submitted')->orderBy('attempt_no')->get();
        $per = $all->groupBy('user_id')->map(fn ($as) => $package->isTryout() ? $as->first() : $as->sortByDesc('score')->first());

        $rank = 0;
        $prev = null;

        return $per->sortBy([['score', 'desc'], ['submitted_at', 'asc']])->values()->map(function ($a, $i) use (&$rank, &$prev) {
            if ($prev === null || (float) $a->score !== $prev) {
                $rank = $i + 1;
            }
            $prev = (float) $a->score;
            $a->rank = $rank;
            $a->attempts_total = $a->attempt_no;

            return $a;
        });
    }

    /** Rata-rata capaian per Sub Materi untuk sekumpulan sesi. */
    public function subtopicAverages(Collection $attempts): Collection
    {
        $rows = collect();
        foreach ($attempts as $a) {
            foreach ($this->attempts->subtopicBreakdown($a) as $b) {
                $rows->push($b);
            }
        }

        return $rows->groupBy('subtopic_id')->map(function ($g) {
            $total = $g->sum('total');
            $correct = $g->sum('correct');
            $score = $total ? round($correct / $total * 100, 2) : 0;

            return ['topic' => $g->first()['topic'], 'topic_sort' => $g->first()['topic_sort'], 'subtopic' => $g->first()['subtopic'],
                'total' => $total, 'correct' => $correct, 'score' => $score, 'category' => Scoring::category($score), 'n' => $g->count()];
        })->sortBy([['topic_sort', 'asc'], ['subtopic', 'asc']])->values();
    }

    /**
     * Analisis butir: tingkat kesukaran (p = proporsi benar), daya pembeda (D = p_atas − p_bawah, kelompok 27%),
     * dan sebaran pilihan opsi.
     */
    public function itemAnalysis(Package $package, Collection $attempts): Collection
    {
        $n = $attempts->count();
        $sorted = $attempts->sortByDesc('score')->values();
        $k = $n >= 4 ? max(1, (int) round($n * 0.27)) : 0;
        $upper = $sorted->take($k)->pluck('id');
        $lower = $sorted->reverse()->take($k)->pluck('id');

        $ids = $attempts->pluck('id');
        $answers = \App\Models\AttemptAnswer::whereIn('attempt_id', $ids)->get()->groupBy('question_id');
        $questions = $package->questions()->with(['options', 'subtopic.topic'])->get();

        return $questions->map(function (Question $q) use ($answers, $n, $upper, $lower, $k) {
            $as = $answers[$q->id] ?? collect();
            $correct = $as->where('is_correct', true)->count();
            $p = $n ? $correct / $n : null;
            $d = null;
            if ($k > 0) {
                $pu = $as->whereIn('attempt_id', $upper)->where('is_correct', true)->count() / $k;
                $pl = $as->whereIn('attempt_id', $lower)->where('is_correct', true)->count() / $k;
                $d = round($pu - $pl, 2);
            }
            $dist = [];
            if ($q->type !== 'kategori') {
                foreach ($q->options as $i => $o) {
                    $cnt = $as->filter(fn ($a) => is_array($a->answer) && in_array($o->id, array_map('intval', $a->answer), true))->count();
                    $dist[] = ['label' => chr(65 + $i), 'count' => $cnt, 'key' => $o->is_correct];
                }
            }
            $blank = $as->filter(fn ($a) => empty($a->answer))->count() + max(0, $n - $as->count());

            return [
                'question' => $q,
                'p' => $p,
                'p_label' => $p === null ? '—' : ($p > 0.7 ? 'Mudah' : ($p >= 0.3 ? 'Sedang' : 'Sukar')),
                'd' => $d,
                'd_label' => $d === null ? 'Data kurang' : ($d >= 0.4 ? 'Sangat baik' : ($d >= 0.3 ? 'Baik' : ($d >= 0.2 ? 'Cukup' : 'Perlu revisi'))),
                'correct' => $correct,
                'dist' => $dist,
                'blank' => $blank,
            ];
        });
    }

    /** Riwayat Try Out & capaian per Sub Materi seorang siswa. */
    public function studentProgress(User $user): array
    {
        $attempts = Attempt::with('package.subject')->where('user_id', $user->id)->where('status', 'submitted')
            ->orderBy('submitted_at')->get();
        $bySubject = $attempts->groupBy(fn ($a) => $a->package->subject->name);
        $trend = $bySubject->map(fn ($as) => $as->filter(fn ($a) => $a->package->isTryout())->values()->map(fn ($a) => [
            'label' => $a->package->title, 'date' => $a->submitted_at->translatedFormat('d M'), 'score' => (float) $a->score,
        ]));
        $subjects = $bySubject->map(fn ($as) => $this->subtopicAverages($as));

        return compact('attempts', 'trend', 'subjects');
    }
}

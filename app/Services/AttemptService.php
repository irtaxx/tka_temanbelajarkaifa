<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Package;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttemptService
{
    /** Toleransi jaringan (detik) untuk simpanan yang tiba tepat setelah waktu habis. */
    public const GRACE_SECONDS = 5;

    /**
     * Mulai sesi baru. Urutan soal ditentukan sekali di server: soal grup tetap satu blok.
     */
    public function start(Package $package, User $user): Attempt
    {
        $package->loadMissing('questions.options');
        $questions = $package->questions;

        // Bangun blok: soal tunggal = blok sendiri, soal grup = satu blok per stimulus
        $blocks = [];
        foreach ($questions as $q) {
            $key = $q->stimulus_id ? 's'.$q->stimulus_id : 'q'.$q->id;
            $blocks[$key][] = $q;
        }
        $blocks = array_values($blocks);
        if ($package->shuffle_questions) {
            shuffle($blocks);
        }
        $order = [];
        foreach ($blocks as $block) {
            usort($block, fn ($a, $b) => [$a->stimulus_order, $a->pivot->position] <=> [$b->stimulus_order, $b->pivot->position]);
            foreach ($block as $q) {
                $order[] = $q->id;
            }
        }

        $optionOrder = [];
        foreach ($questions as $q) {
            $ids = $q->options->pluck('id')->all();
            if ($package->shuffle_options && $q->type !== 'kategori') {
                shuffle($ids);
            }
            $optionOrder[$q->id] = $ids;
        }

        $now = now();
        $deadline = null;
        if ($package->hasTimer()) {
            $deadline = $now->copy()->addMinutes($package->duration_minutes);
            if ($package->isTryout() && $package->ends_at && $deadline->gt($package->ends_at)) {
                $deadline = $package->ends_at->copy();
            }
        }

        $no = (int) Attempt::where('package_id', $package->id)->where('user_id', $user->id)->max('attempt_no') + 1;

        return Attempt::create([
            'package_id' => $package->id,
            'user_id' => $user->id,
            'attempt_no' => $no,
            'status' => 'ongoing',
            'started_at' => $now,
            'deadline_at' => $deadline,
            'question_order' => $order,
            'option_order' => $optionOrder,
            'total_questions' => count($order),
        ]);
    }

    /** Apakah simpanan masih diterima (waktu server + toleransi). */
    public function acceptsWrites(Attempt $attempt): bool
    {
        if (! $attempt->isOngoing()) {
            return false;
        }
        if ($attempt->deadline_at === null) {
            return true;
        }

        return now()->lte($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS));
    }

    public function saveAnswer(Attempt $attempt, int $questionId, $answer, ?bool $flagged): AttemptAnswer
    {
        $data = [];
        if ($answer !== '__keep__') {
            $data['answer'] = $this->normalize($attempt, $questionId, $answer);
        }
        if ($flagged !== null) {
            $data['is_flagged'] = $flagged;
        }

        return AttemptAnswer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $questionId],
            $data
        );
    }

    /** Hanya simpan id opsi yang memang milik soal tersebut. */
    private function normalize(Attempt $attempt, int $questionId, $answer)
    {
        $valid = collect($attempt->option_order[$questionId] ?? [])->map(fn ($v) => (int) $v);
        if ($answer === null || $answer === '' || $answer === []) {
            return null;
        }
        if (is_array($answer) && ! array_is_list($answer)) {
            // kategori: {optionId: categoryIndex}
            $out = [];
            foreach ($answer as $optId => $cat) {
                if ($valid->contains((int) $optId) && $cat !== null && $cat !== '') {
                    $out[(string) (int) $optId] = (int) $cat;
                }
            }

            return $out ?: null;
        }
        $ids = collect((array) $answer)->map(fn ($v) => (int) $v)->filter(fn ($v) => $valid->contains($v))->unique()->values()->all();

        return $ids ?: null;
    }

    /** Selesaikan sesi dan hitung skor. Aman dipanggil berulang. */
    public function submit(Attempt $attempt, string $reason = 'manual'): Attempt
    {
        return DB::transaction(function () use ($attempt, $reason) {
            $attempt = Attempt::lockForUpdate()->find($attempt->id);
            if ($attempt->isSubmitted()) {
                return $attempt;
            }
            $questions = Question::with('options')->whereIn('id', $attempt->question_order)->get()->keyBy('id');
            $answers = $attempt->answers()->get()->keyBy('question_id');
            $correct = 0;
            foreach ($attempt->question_order as $qid) {
                $q = $questions[$qid] ?? null;
                if (! $q) {
                    continue;
                }
                $ans = $answers[$qid] ?? null;
                $ok = $q->isCorrect($ans?->answer);
                if ($ok) {
                    $correct++;
                }
                AttemptAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $qid],
                    ['is_correct' => $ok]
                );
            }
            $total = count($attempt->question_order);
            $submittedAt = now();
            if ($reason === 'timeout' && $attempt->deadline_at && $submittedAt->gt($attempt->deadline_at)) {
                $submittedAt = $attempt->deadline_at;
            }
            $attempt->update([
                'status' => 'submitted',
                'submitted_at' => $submittedAt,
                'submit_reason' => $reason,
                'correct_count' => $correct,
                'total_questions' => $total,
                'score' => $total > 0 ? round($correct / $total * 100, 2) : 0,
            ]);

            return $attempt;
        });
    }

    /** Finalisasi semua sesi yang waktunya sudah habis (dipanggil cron & saat halaman dibuka). */
    public function finalizeExpired(): int
    {
        $n = 0;
        Attempt::where('status', 'ongoing')
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->orderBy('id')
            ->each(function (Attempt $a) use (&$n) {
                $this->submit($a, 'timeout');
                $n++;
            });

        return $n;
    }

    public function finalizeIfExpired(Attempt $attempt): Attempt
    {
        if ($attempt->isOngoing() && $attempt->deadline_at && now()->gt($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            return $this->submit($attempt, 'timeout');
        }

        return $attempt;
    }

    /**
     * Rekap per Sub Materi untuk satu sesi.
     *
     * @return Collection<int, array{topic:string, subtopic:string, subtopic_id:int, total:int, correct:int, score:float, category:array}>
     */
    public function subtopicBreakdown(Attempt $attempt): Collection
    {
        $questions = Question::with('subtopic.topic')->whereIn('id', $attempt->question_order)->get()->keyBy('id');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        return collect($attempt->question_order)
            ->map(fn ($qid) => $questions[$qid] ?? null)->filter()
            ->groupBy('subtopic_id')
            ->map(function ($qs) use ($answers) {
                $st = $qs->first()->subtopic;
                $total = $qs->count();
                $correct = $qs->filter(fn ($q) => (bool) ($answers[$q->id]->is_correct ?? false))->count();
                $score = $total ? round($correct / $total * 100, 2) : 0;

                return [
                    'subtopic_id' => $st->id,
                    'topic' => $st->topic->name,
                    'topic_sort' => $st->topic->sort,
                    'subtopic' => $st->name,
                    'total' => $total,
                    'correct' => $correct,
                    'score' => $score,
                    'category' => Scoring::category($score),
                ];
            })
            ->sortBy([['topic_sort', 'asc'], ['subtopic', 'asc']])
            ->values();
    }
}

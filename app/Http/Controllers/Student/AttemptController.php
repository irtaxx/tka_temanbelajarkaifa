<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Package;
use App\Models\Question;
use App\Services\AttemptService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttemptController extends Controller
{
    public function __construct(private AttemptService $service) {}

    private function authorizePackage(Request $request, Package $package): void
    {
        $u = $request->user();
        abort_unless($package->is_published && $package->jenjang === $u->jenjang
            && $package->students()->whereKey($u->id)->exists(), 404);
    }

    private function own(Request $request, Attempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }

    public function show(Request $request, Package $package)
    {
        $this->authorizePackage($request, $package);
        $package->load('subject', 'subtopics.topic')->loadCount('questions');
        $attempts = $package->attempts()->where('user_id', $request->user()->id)->orderByDesc('attempt_no')->get()
            ->map(fn ($a) => $this->service->finalizeIfExpired($a));
        $ongoing = $attempts->firstWhere('status', 'ongoing');
        $canStart = $package->windowState() === 'open' && $package->questions_count > 0
            && ($ongoing || ! $package->isTryout() || $attempts->isEmpty());

        return view('student.package', compact('package', 'attempts', 'ongoing', 'canStart'));
    }

    public function start(Request $request, Package $package)
    {
        $this->authorizePackage($request, $package);
        $user = $request->user();

        $attempt = DB::transaction(function () use ($package, $user) {
            // kunci baris paket agar klik ganda tidak membuat dua sesi
            Package::whereKey($package->id)->lockForUpdate()->first();
            $existing = Attempt::where('package_id', $package->id)->where('user_id', $user->id)->orderByDesc('id')->get();
            $ongoing = $existing->firstWhere('status', 'ongoing');
            if ($ongoing) {
                return $this->service->finalizeIfExpired($ongoing)->isOngoing() ? $ongoing : null;
            }
            if ($package->windowState() !== 'open') {
                return null;
            }
            if ($package->isTryout() && $existing->isNotEmpty()) {
                return null;
            }
            if (! $package->questions()->exists()) {
                return null;
            }

            return $this->service->start($package, $user);
        });

        if (! $attempt) {
            return redirect()->route('exam.show', $package)->with('warn', 'Sesi tidak dapat dimulai. Periksa jadwal paket, atau Try Out ini sudah pernah Anda kerjakan.');
        }

        return redirect()->route('exam.take', $attempt);
    }

    public function take(Request $request, Attempt $attempt)
    {
        $this->own($request, $attempt);
        $attempt = $this->service->finalizeIfExpired($attempt);
        if ($attempt->isSubmitted()) {
            return redirect()->route('exam.result', $attempt);
        }
        $attempt->load('package.subject');
        $questions = Question::with(['options', 'stimulus'])->whereIn('id', $attempt->question_order)->get()->keyBy('id');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        $payload = collect($attempt->question_order)->map(function ($qid, $i) use ($questions, $attempt) {
            $q = $questions[$qid] ?? null;
            if (! $q) {
                return null;
            }
            $optOrder = collect($attempt->option_order[$qid] ?? $q->options->pluck('id'))->map(fn ($v) => (int) $v);
            $opts = $q->options->keyBy('id');

            return [
                'id' => $q->id,
                'no' => $i + 1,
                'type' => $q->type,
                'body' => $q->body,
                'labels' => $q->type === 'kategori' ? $q->labels() : [],
                'stimulus' => $q->stimulus ? ['id' => $q->stimulus->id, 'title' => $q->stimulus->title, 'content' => $q->stimulus->content] : null,
                // Kunci jawaban TIDAK dikirim ke browser
                'options' => $optOrder->filter(fn ($id) => $opts->has($id))->map(fn ($id) => ['id' => $id, 'content' => $opts[$id]->content])->values(),
            ];
        })->filter()->values();

        $ans = [];
        $flags = [];
        foreach ($answers as $qid => $a) {
            if ($a->answer !== null) {
                $ans[$qid] = $a->answer;
            }
            if ($a->is_flagged) {
                $flags[$qid] = true;
            }
        }

        return view('student.exam', [
            'attempt' => $attempt,
            'config' => [
                'questions' => $payload,
                'answers' => (object) $ans,
                'flags' => (object) $flags,
                'remaining' => $attempt->remainingSeconds(),
                'saveUrl' => route('exam.answer', $attempt),
                'pingUrl' => route('exam.ping', $attempt),
                'submitUrl' => route('exam.submit', $attempt),
                'resultUrl' => route('exam.result', $attempt),
                'storageKey' => 'tka-attempt-'.$attempt->id,
            ],
        ]);
    }

    public function answer(Request $request, Attempt $attempt)
    {
        $this->own($request, $attempt);
        if (! $this->service->acceptsWrites($attempt)) {
            $this->service->finalizeIfExpired($attempt);

            return response()->json(['status' => 'closed', 'message' => 'Waktu sudah habis atau sesi sudah dikumpulkan.'], 409);
        }
        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer' => ['nullable'],
            'flagged' => ['nullable', 'boolean'],
        ]);
        abort_unless(in_array((int) $data['question_id'], array_map('intval', $attempt->question_order), true), 422);

        $this->service->saveAnswer($attempt, (int) $data['question_id'], $data['answer'] ?? null, $request->has('flagged') ? $request->boolean('flagged') : null);

        return response()->json(['status' => 'ok', 'remaining' => $attempt->remainingSeconds()]);
    }

    public function ping(Request $request, Attempt $attempt)
    {
        $this->own($request, $attempt);
        $attempt = $this->service->finalizeIfExpired($attempt);

        return response()->json(['status' => $attempt->status, 'remaining' => $attempt->isOngoing() ? $attempt->remainingSeconds() : 0]);
    }

    public function submit(Request $request, Attempt $attempt)
    {
        $this->own($request, $attempt);
        if ($attempt->isOngoing()) {
            $reason = $attempt->isExpired() ? 'timeout' : 'manual';
            $this->service->submit($attempt, $reason);
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'submitted', 'redirect' => route('exam.result', $attempt)])
            : redirect()->route('exam.result', $attempt);
    }

    public function result(Request $request, Attempt $attempt, ReportService $reports)
    {
        $this->own($request, $attempt);
        $attempt = $this->service->finalizeIfExpired($attempt);
        if ($attempt->isOngoing()) {
            return redirect()->route('exam.take', $attempt);
        }

        return view('student.result', $reports->attemptReport($attempt) + ['staffView' => false]);
    }

    public function pdf(Request $request, Attempt $attempt, ReportService $reports)
    {
        $this->own($request, $attempt);
        abort_unless($attempt->isSubmitted(), 404);

        return $reports->attemptPdf($attempt);
    }
}

<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\AttemptService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class StudentHomeController extends Controller
{
    public function index(Request $request, AttemptService $service)
    {
        $user = $request->user();
        $packages = $user->packages()->with('subject')->withCount('questions')
            ->where('is_published', true)->where('jenjang', $user->jenjang)
            ->orderByRaw('starts_at IS NULL, starts_at DESC')->get();
        $attempts = $user->attempts()->whereIn('package_id', $packages->pluck('id'))->orderByDesc('id')->get()
            ->map(fn ($a) => $service->finalizeIfExpired($a))->groupBy('package_id');

        $cards = $packages->map(function ($p) use ($attempts) {
            $as = $attempts[$p->id] ?? collect();
            $ongoing = $as->firstWhere('status', 'ongoing');
            $done = $as->where('status', 'submitted');
            $best = $done->sortByDesc('score')->first();
            $state = match (true) {
                (bool) $ongoing => 'ongoing',
                $p->isTryout() && $done->isNotEmpty() => 'done',
                $p->windowState() === 'upcoming' => 'upcoming',
                $p->windowState() === 'closed' => 'closed',
                default => 'ready',
            };

            return ['package' => $p, 'state' => $state, 'ongoing' => $ongoing, 'last' => $done->first(), 'best' => $best, 'count' => $done->count()];
        });

        return view('student.home', ['cards' => $cards, 'user' => $user]);
    }

    public function progress(Request $request, ReportService $reports)
    {
        return view('student.progress', $reports->studentProgress($request->user()) + ['student' => $request->user(), 'staffView' => false]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Package;
use App\Models\Question;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        return auth()->user()->isSiswa()
            ? redirect()->route('student.home')
            : redirect()->route('staff.dashboard');
    }

    public function staff()
    {
        $month = Attempt::where('status', 'submitted')->where('submitted_at', '>=', now()->startOfMonth());
        $stats = [
            'siswa' => User::where('role', 'siswa')->where('is_active', true)->count(),
            'soal' => Question::count(),
            'sesi_bulan' => (clone $month)->count(),
            'rata_bulan' => (clone $month)->avg('score'),
        ];
        $packages = Package::with('subject')->withCount(['students', 'attempts as submitted_count' => fn ($q) => $q->where('status', 'submitted')])
            ->latest()->take(8)->get();
        $recent = Attempt::with(['user', 'package'])->where('status', 'submitted')->latest('submitted_at')->take(8)->get();

        return view('staff.dashboard', compact('stats', 'packages', 'recent'));
    }
}

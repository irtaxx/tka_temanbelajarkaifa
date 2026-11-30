<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $students = User::where('role', 'siswa')
            ->withCount(['attempts as done_count' => fn ($q) => $q->where('status', 'submitted')])
            ->withAvg(['attempts as avg_score' => fn ($q) => $q->where('status', 'submitted')], 'score')
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('username', 'like', "%$s%")->orWhere('kelas', 'like', "%$s%")))
            ->orderBy('jenjang')->orderBy('kelas')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('staff.students.index', compact('students'));
    }

    public function show(User $user, ReportService $reports)
    {
        abort_unless($user->isSiswa(), 404);

        return view('student.progress', $reports->studentProgress($user) + ['student' => $user, 'staffView' => true]);
    }

    public function resetPassword(User $user)
    {
        abort_unless($user->isSiswa(), 403);
        $new = Str::lower(Str::random(4)).random_int(1000, 9999);
        $user->update(['password' => $new]);

        return back()->with('ok', "Password {$user->name} direset menjadi: $new (berikan ke siswa, lalu minta ia menggantinya).");
    }
}

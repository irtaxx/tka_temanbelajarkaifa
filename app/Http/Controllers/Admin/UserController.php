<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SheetExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('username', 'like', "%$s%")))
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'tentor' THEN 2 ELSE 3 END")->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'siswa', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        User::create($data);

        return redirect()->route('users.index')->with('ok', 'Akun berhasil dibuat.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === $request->user()->id) {
            $data['role'] = 'admin';
            $data['is_active'] = true;
        }
        $user->update($data);

        return redirect()->route('users.index')->with('ok', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa menghapus akun sendiri.');
        $user->delete();

        return back()->with('ok', 'Akun dihapus.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:120'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'jenjang' => ['nullable', 'required_if:role,siswa', Rule::in(['SD', 'SMP'])],
            'kelas' => ['nullable', 'string', 'max:50'],
            'sekolah' => ['nullable', 'string', 'max:120'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6'],
        ], ['jenjang.required_if' => 'Jenjang wajib diisi untuk siswa.'], ['name' => 'nama']);
        $data['is_active'] = $request->boolean('is_active');
        if ($data['role'] !== 'siswa') {
            $data['jenjang'] = null;
        }

        return $data;
    }

    /* ---------------- Import Excel ---------------- */

    public function importForm()
    {
        return view('admin.users.import');
    }

    public function template()
    {
        return Excel::download(new SheetExport('Siswa', ['nama', 'username', 'password', 'jenjang', 'kelas', 'sekolah'], [
            ['Contoh Siswa Satu', 'contoh.siswa1', 'rahasia123', 'SD', '6A', 'SDN 1 Contoh'],
            ['Contoh Siswa Dua', 'contoh.siswa2', 'rahasia123', 'SMP', '9B', 'SMPN 2 Contoh'],
        ]), 'template-import-siswa.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);
        $sheets = SheetReader::read($request->file('file'));
        $rows = reset($sheets) ?: [];
        $errors = [];
        $valid = [];
        $seen = [];
        foreach ($rows as $r) {
            $line = $r['__line'];
            $u = strtolower($r['username'] ?? '');
            $j = strtoupper($r['jenjang'] ?? '');
            if (($r['nama'] ?? '') === '' || $u === '' || ($r['password'] ?? '') === '') {
                $errors[] = "Baris $line: nama, username, dan password wajib diisi.";
                continue;
            }
            if (! preg_match('/^[a-z0-9._-]+$/', $u)) {
                $errors[] = "Baris $line: username \"$u\" hanya boleh huruf kecil, angka, titik, minus, dan garis bawah.";
                continue;
            }
            if (! in_array($j, ['SD', 'SMP'], true)) {
                $errors[] = "Baris $line: jenjang harus SD atau SMP.";
                continue;
            }
            if (strlen($r['password']) < 6) {
                $errors[] = "Baris $line: password minimal 6 karakter.";
                continue;
            }
            if (isset($seen[$u]) || User::where('username', $u)->exists()) {
                $errors[] = "Baris $line: username \"$u\" sudah dipakai.";
                continue;
            }
            $seen[$u] = true;
            $valid[] = ['name' => $r['nama'], 'username' => $u, 'password' => $r['password'], 'jenjang' => $j,
                'kelas' => $r['kelas'] ?? null, 'sekolah' => $r['sekolah'] ?? null, 'role' => 'siswa', 'is_active' => true];
        }

        if ($errors) {
            return back()->with('import_errors', $errors)->with('warn', 'Import dibatalkan. Perbaiki baris yang bermasalah lalu unggah ulang; tidak ada akun yang dibuat.');
        }
        DB::transaction(fn () => collect($valid)->each(fn ($d) => User::create($d)));

        return redirect()->route('users.index', ['role' => 'siswa'])->with('ok', count($valid).' akun siswa berhasil diimpor.');
    }
}

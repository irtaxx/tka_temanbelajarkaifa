@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="page-title">Pengguna</h1>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('users.import') }}" class="btn btn-secondary">Import siswa dari Excel</a>
        <a href="{{ route('users.create') }}" class="btn btn-primary">+ Tambah akun</a>
    </div>
</div>

<form class="card card-pad mb-4 grid gap-3 sm:grid-cols-4" method="get">
    <input class="input sm:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari nama atau username">
    <select class="input" name="role">
        <option value="">Semua peran</option>
        @foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach
    </select>
    <div class="flex gap-2">
        <select class="input" name="jenjang">
            <option value="">Semua jenjang</option>
            @foreach(['SD','SMP'] as $j)<option @selected(request('jenjang') === $j)>{{ $j }}</option>@endforeach
        </select>
        <button class="btn btn-secondary">Saring</button>
    </div>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Jenjang / Kelas</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse($users as $user)
            <tr>
                <td class="font-semibold">{{ $user->name }}</td>
                <td class="font-mono text-xs">{{ $user->username }}</td>
                <td><span class="badge {{ ['admin' => 'badge-purple', 'tentor' => 'badge-blue', 'siswa' => 'badge-gray'][$user->role] }}">{{ $user->roleLabel() }}</span></td>
                <td>{{ $user->jenjang ?? '–' }}@if($user->kelas) · {{ $user->kelas }}@endif</td>
                <td>@if($user->is_active)<span class="badge badge-green">Aktif</span>@else<span class="badge badge-red">Nonaktif</span>@endif</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-ghost btn-sm">Ubah</a>
                    @if($user->id !== auth()->id())
                    <form method="post" action="{{ route('users.destroy', $user) }}" class="inline" x-data @submit="if(!confirm('Hapus akun {{ addslashes($user->name) }}? Riwayat ujiannya ikut terhapus.')) $event.preventDefault()">
                        @csrf @method('delete')<button class="btn btn-ghost btn-sm text-k-red">Hapus</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada pengguna yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection

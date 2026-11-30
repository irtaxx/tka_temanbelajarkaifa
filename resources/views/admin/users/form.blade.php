@extends('layouts.app')
@section('title', $user->exists ? 'Ubah akun' : 'Tambah akun')

@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('users.index') }}" class="text-sm font-semibold text-brand-700">← Kembali ke daftar pengguna</a>
    <h1 class="page-title mt-2 mb-4">{{ $user->exists ? 'Ubah akun' : 'Tambah akun' }}</h1>

    <form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card card-pad grid gap-4 sm:grid-cols-2"
          x-data="{ role: '{{ old('role', $user->role) }}' }">
        @csrf @if($user->exists) @method('put') @endif
        <div class="sm:col-span-2">
            <label class="label" for="name">Nama lengkap</label>
            <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div>
            <label class="label" for="username">Username</label>
            <input class="input" id="username" name="username" value="{{ old('username', $user->username) }}" required>
            <p class="help">Huruf, angka, minus, garis bawah. Dipakai untuk login.</p>
        </div>
        <div>
            <label class="label" for="password">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label>
            <input class="input" id="password" name="password" type="text" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}>
            <p class="help">Minimal 6 karakter.</p>
        </div>
        <div>
            <label class="label" for="role">Peran</label>
            <select class="input" id="role" name="role" x-model="role" @disabled($user->id === auth()->id())>
                @foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            @if($user->id === auth()->id())<input type="hidden" name="role" value="admin"><p class="help">Peran akun sendiri tidak bisa diubah.</p>@endif
        </div>
        <div>
            <label class="label" for="email">Email (opsional)</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email', $user->email) }}">
        </div>
        <template x-if="role === 'siswa'">
            <div class="contents">
                <div>
                    <label class="label" for="jenjang">Jenjang</label>
                    <select class="input" id="jenjang" name="jenjang">
                        <option value="">Pilih jenjang</option>
                        @foreach(['SD','SMP'] as $j)<option @selected(old('jenjang', $user->jenjang) === $j)>{{ $j }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="kelas">Kelas (opsional)</label>
                    <input class="input" id="kelas" name="kelas" value="{{ old('kelas', $user->kelas) }}" placeholder="mis. 6A">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="sekolah">Asal sekolah (opsional)</label>
                    <input class="input" id="sekolah" name="sekolah" value="{{ old('sekolah', $user->sekolah) }}">
                </div>
            </div>
        </template>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $user->is_active))> Akun aktif (bisa login)
        </label>
        <div class="flex justify-end gap-2 sm:col-span-2">
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>
@endsection

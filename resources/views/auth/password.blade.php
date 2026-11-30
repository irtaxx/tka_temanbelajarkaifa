@extends('layouts.app')
@section('title', 'Ganti password')

@section('content')
<div class="mx-auto max-w-md">
    <h1 class="page-title mb-4">Ganti password</h1>
    <form method="post" action="{{ route('password.update') }}" class="card card-pad space-y-4">
        @csrf @method('put')
        <div>
            <label class="label" for="current_password">Password lama</label>
            <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <div>
            <label class="label" for="password">Password baru</label>
            <input class="input" type="password" id="password" name="password" required autocomplete="new-password">
            <p class="help">Minimal 8 karakter.</p>
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password baru</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('home') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan password</button>
        </div>
    </form>
</div>
@endsection

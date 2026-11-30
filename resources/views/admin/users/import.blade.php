@extends('layouts.app')
@section('title', 'Import siswa')

@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('users.index') }}" class="text-sm font-semibold text-brand-700">← Kembali ke daftar pengguna</a>
    <h1 class="page-title mt-2 mb-4">Import akun siswa dari Excel</h1>

    <div class="card card-pad mb-4 space-y-2 text-sm">
        <p><b>1.</b> Unduh template, isi satu siswa per baris. Kolom: <code>nama</code>, <code>username</code>, <code>password</code>, <code>jenjang</code> (SD/SMP), <code>kelas</code>, <code>sekolah</code>.</p>
        <p><b>2.</b> Unggah file. Jika ada satu baris bermasalah, seluruh import dibatalkan dan daftar barisnya ditampilkan.</p>
        <a href="{{ route('users.template') }}" class="btn btn-secondary btn-sm">Unduh template (.xlsx)</a>
    </div>

    <form method="post" action="{{ route('users.import.store') }}" enctype="multipart/form-data" class="card card-pad space-y-4">
        @csrf
        <div>
            <label class="label" for="file">File Excel / CSV</label>
            <input class="input" type="file" id="file" name="file" accept=".xlsx,.xls,.csv" required>
        </div>
        <div class="flex justify-end"><button class="btn btn-primary">Import</button></div>
    </form>
</div>
@endsection

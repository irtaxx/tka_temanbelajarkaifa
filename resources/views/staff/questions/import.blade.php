@extends('layouts.app')
@section('title', 'Import soal')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('questions.index') }}" class="text-sm font-semibold text-brand-700">← Bank Soal</a>
    <h1 class="page-title mt-2 mb-4">Import soal dari Excel</h1>

    <div class="card card-pad mb-4 space-y-3 text-sm">
        <p>Template berisi 3 sheet:</p>
        <ul class="list-disc space-y-1 pl-5">
            <li><b>Soal</b>: satu soal per baris (PG, MCMA, atau KATEGORI), lengkap dengan kunci dan pembahasan.</li>
            <li><b>Stimulus</b>: teks bacaan/tabel bersama untuk soal grup. Soal di sheet Soal merujuk lewat <code>kode_stimulus</code>.</li>
            <li><b>Petunjuk</b>: cara mengisi tiap kolom.</li>
        </ul>
        <p>Rumus ditulis LaTeX di antara tanda <code>$</code>. Gambar dan tabel ditambahkan lewat editor setelah import. Kalau ada baris yang salah, <b>seluruh import dibatalkan</b> dan daftar barisnya ditampilkan.</p>
        <p>Nama Materi dan Sub Materi harus sama dengan menu Matriks Asesmen. Kode mata uji:
            @foreach($subjects as $s)<code>{{ $s->code }}</code> = {{ $s->name }}@if(! $loop->last); @endif @endforeach.</p>
        <a href="{{ route('questions.template') }}" class="btn btn-secondary btn-sm">Unduh template (.xlsx)</a>
    </div>

    <form method="post" action="{{ route('questions.import.store') }}" enctype="multipart/form-data" class="card card-pad space-y-4">
        @csrf
        <div>
            <label class="label" for="file">File Excel</label>
            <input class="input" type="file" id="file" name="file" accept=".xlsx,.xls" required>
        </div>
        <div class="flex justify-end"><button class="btn btn-primary">Import soal</button></div>
    </form>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Peserta · '.$package->title)

@section('content')
<a href="{{ route('packages.index') }}" class="text-sm font-semibold text-brand-700">← Paket</a>
<h1 class="page-title mt-2 mb-1">{{ $package->title }}</h1>
@include('staff.packages.steps', ['step' => 3])

<form method="post" action="{{ route('packages.students.sync', $package) }}"
      x-data="{ selected: @js(array_map('intval', $assigned)), all: @js($students->pluck('id')), filter: '' ,
                visible(name, kelas) { const f = this.filter.toLowerCase(); return !f || name.toLowerCase().includes(f) || (kelas || '').toLowerCase().includes(f); } }">
    @csrf @method('put')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm">Siswa aktif jenjang <b>{{ $package->jenjang }}</b>. Terpilih <b x-text="selected.length"></b> dari {{ $students->count() }}.</p>
        <div class="flex flex-wrap gap-2">
            <input class="input w-56" x-model="filter" placeholder="Cari nama / kelas">
            <button type="button" class="btn btn-secondary btn-sm" @click="selected = [...all]">Pilih semua</button>
            <button type="button" class="btn btn-secondary btn-sm" @click="selected = []">Kosongkan</button>
            <button class="btn btn-primary btn-sm">Simpan peserta</button>
        </div>
    </div>
    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th class="w-10"></th><th>Nama</th><th>Username</th><th>Kelas</th><th>Sekolah</th></tr></thead>
            <tbody>
            @forelse($students as $s)
                <tr x-show="visible(@js($s->name), @js($s->kelas))">
                    <td><input type="checkbox" class="rounded" name="students[]" value="{{ $s->id }}" x-model.number="selected" id="s{{ $s->id }}"></td>
                    <td><label for="s{{ $s->id }}" class="font-semibold">{{ $s->name }}</label></td>
                    <td class="font-mono text-xs">{{ $s->username }}</td>
                    <td>{{ $s->kelas ?? '—' }}</td>
                    <td class="text-slate-600">{{ $s->sekolah ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada siswa aktif jenjang {{ $package->jenjang }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</form>
@endsection

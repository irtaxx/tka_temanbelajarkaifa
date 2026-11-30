@extends('layouts.app')
@section('title', 'Masuk')
@section('bare', true)
@section('main_class', 'min-h-screen')

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-brand-500 lg:flex lg:flex-col lg:justify-between lg:p-12">
        <div class="absolute -top-24 -right-24 h-80 w-80 rounded-full bg-brand-400"></div>
        <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-brand-600"></div>
        <div class="relative">
            <div class="text-sm font-bold tracking-widest text-brand-100 uppercase">Program Intensif TKA</div>
            <h1 class="mt-3 max-w-md text-4xl leading-tight font-extrabold text-white">Latihan dan Try Out TKA SD &amp; SMP berbasis komputer.</h1>
            <p class="mt-4 max-w-md text-brand-50">Bahasa Indonesia &amp; Literasi · Matematika &amp; Numerasi. Soal PG, PGK MCMA, dan PGK Kategori dengan rapor capaian per Sub Materi.</p>
        </div>
        <div class="relative flex gap-2">
            @foreach(['bg-k-red','bg-k-orange','bg-k-yellow','bg-k-green','bg-white','bg-k-navy','bg-k-purple','bg-k-magenta'] as $c)
                <span class="h-3 w-3 rounded-full {{ $c }}"></span>
            @endforeach
        </div>
    </div>

    <div class="flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <img src="{{ asset('images/logo-kaifa.png') }}" alt="Teman Belajar Kaifa" class="mx-auto mb-8 h-20 w-auto">
            <h2 class="text-center text-xl font-extrabold">Masuk ke akun Anda</h2>
            <p class="mt-1 text-center text-sm text-slate-500">Akun dibuat oleh admin bimbel. Lupa password? Hubungi tentor atau admin.</p>

            @include('partials.flash', ['hideErrorSummary' => true])

            <form method="post" action="{{ url('/login') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="label" for="username">Username</label>
                    <input class="input" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autofocus required>
                    @error('username')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div x-data="{ show: false }">
                    <label class="label" for="password">Password</label>
                    <div class="relative">
                        <input class="input pr-16" id="password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" required>
                        <button type="button" class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-brand-700" @click="show = !show" x-text="show ? 'Sembunyi' : 'Lihat'">Lihat</button>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya di perangkat ini</label>
                <button class="btn btn-primary w-full py-2.5">Masuk</button>
            </form>
        </div>
    </div>
</div>
@endsection

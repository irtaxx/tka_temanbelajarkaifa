<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Try Out TKA') · Teman Belajar Kaifa</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kaifa-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@if(View::hasSection('bare'))
    <main class="@yield('main_class')">@yield('content')</main>
@else
@php
    $u = auth()->user();
    // [route, label, pola aktif, ikon, warna ikon]
    $groups = $u->isSiswa()
        ? ['Utama' => [
            ['student.home', 'Beranda', 'student.home|exam.*', 'home', 'ic-cyan'],
            ['student.progress', 'Perkembangan', 'student.progress', 'trend', 'ic-green'],
          ]]
        : array_filter([
            'Utama' => [
                ['staff.dashboard', 'Dasbor', 'staff.dashboard', 'grid', 'ic-cyan'],
            ],
            'Bank Soal' => [
                ['questions.index', 'Soal Baru', 'questions.index|questions.create|questions.edit|questions.show|questions.import*|questions.template', 'file', 'ic-orange'],
                ['questions.used', 'Soal Terpakai', 'questions.used', 'archive', 'ic-yellow'],
                ['stimuli.index', 'Stimulus', 'stimuli.*', 'book', 'ic-purple'],
            ],
            'Ujian' => [
                ['packages.index', 'Paket', 'packages.*|reports.package|reports.items|reports.attempt', 'package', 'ic-red'],
                ['students.index', 'Siswa', 'students.*', 'users', 'ic-green'],
            ],
            'Pengaturan' => $u->isAdmin() ? [
                ['matrix.index', 'Matriks Asesmen', 'matrix.*', 'tree', 'ic-yellow'],
                ['users.index', 'Pengguna', 'users.*', 'shield', 'ic-pink'],
                ['system.index', 'Cek Sistem', 'system.*', 'check', 'ic-cyan'],
            ] : null,
        ]);
@endphp
<div x-data="{ open: false }" class="min-h-screen lg:pl-[248px]">
    {{-- Sidebar biru Kaifa --}}
    <aside class="sidebar fixed inset-y-0 left-0 z-40 flex w-[248px] -translate-x-full flex-col overflow-hidden transition-transform duration-200 lg:translate-x-0"
           :style="open ? 'translate: 0 0' : ''" aria-label="Navigasi utama">
        <div class="pointer-events-none absolute -top-20 -right-20 h-52 w-52 rounded-full bg-white/[0.06]"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-20 h-60 w-60 rounded-full bg-black/[0.08]"></div>

        <div class="relative flex items-center gap-2.5 px-5 pt-5 pb-1">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white shadow-sm"><img src="{{ asset('images/kaifa-mark.png') }}" alt="" class="h-7 w-7"></span>
                <span class="leading-tight">
                    <span class="block text-base font-extrabold text-white">Kaifa</span>
                    <span class="block text-[10.5px] font-semibold tracking-wide text-brand-100">Try Out TKA SD &amp; SMP</span>
                </span>
            </a>
            <button type="button" class="ml-auto rounded-lg p-1.5 text-white/80 hover:bg-white/15 hover:text-white lg:hidden" @click="open = false" aria-label="Tutup menu">
                @include('partials.icon', ['name' => 'x', 'class' => 'h-5 w-5'])
            </button>
        </div>

        <nav class="relative flex-1 overflow-y-auto px-3 pb-4">
            @foreach($groups as $label => $items)
                <div class="side-label">{{ $label }}</div>
                <div class="space-y-0.5">
                    @foreach($items as [$r, $text, $pat, $icon, $color])
                        @php($active = request()->routeIs(...explode('|', $pat)))
                        <a href="{{ route($r) }}" @class(['side-link', 'is-active' => $active]) @if($active) aria-current="page" @endif>
                            @include('partials.icon', ['name' => $icon, 'class' => $color])
                            {{ $text }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="relative mx-3 mb-3 rounded-xl bg-white/10 p-2">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-white text-sm font-bold text-brand-600">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-[13px] font-semibold text-white">{{ $u->name }}</div>
                    <div class="truncate text-[11px] text-brand-100">{{ $u->roleLabel() }}@if($u->jenjang) · {{ $u->jenjang }}@endif</div>
                </div>
                <a href="{{ route('password.edit') }}" class="rounded-md p-1.5 text-white/80 hover:bg-white/20 hover:text-white" title="Ganti password" aria-label="Ganti password">
                    @include('partials.icon', ['name' => 'key', 'class' => 'h-4 w-4'])
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-md p-1.5 text-white/80 hover:bg-white/20 hover:text-white" title="Keluar" aria-label="Keluar">
                        @include('partials.icon', ['name' => 'logout', 'class' => 'h-4 w-4'])
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Latar saat menu terbuka di HP --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-brand-900/30 lg:hidden" @click="open = false"></div>

    {{-- Bilah atas khusus HP/tablet --}}
    <div class="sticky top-0 z-20 flex items-center gap-3 bg-[#1f6f98] px-4 py-2.5 lg:hidden">
        <button type="button" class="rounded-lg p-1 text-white" @click="open = true" aria-label="Buka menu">
            @include('partials.icon', ['name' => 'menu', 'class' => 'h-6 w-6'])
        </button>
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white"><img src="{{ asset('images/kaifa-mark.png') }}" alt="" class="h-6 w-6"></span>
        <span class="font-extrabold text-white">Kaifa</span>
    </div>

    <div class="min-w-0">
        @hasSection('header')
            <header class="page-head">
                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8">
                    @yield('header')
                </div>
            </header>
        @endif
        <main class="@yield('main_class', 'px-5 py-6 sm:px-8')">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@endif
@stack('scripts')
</body>
</html>

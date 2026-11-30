@extends('layouts.app')
@section('title', $attempt->package->title)
@section('bare', true)
@section('main_class', '')

@section('content')
<div x-data="cbt(@js($config))" class="flex h-dvh flex-col bg-slate-100" :style="`--qz:${fontScale}`">
    {{-- Bilah atas --}}
    <header class="flex-none bg-white">
        <div class="flex items-center gap-3 px-3 py-2 sm:px-4">
            <img src="{{ asset('images/logo-kaifa.png') }}" alt="Kaifa" class="hidden h-8 w-auto sm:block">
            <div class="min-w-0 flex-1 leading-tight">
                <div class="truncate text-sm font-extrabold">{{ $attempt->package->title }}</div>
                <div class="truncate text-xs text-slate-500">{{ auth()->user()->name }} · {{ $attempt->package->subject->name }}</div>
            </div>
            <div class="hidden items-center gap-1.5 text-xs font-semibold sm:flex" aria-live="polite">
                <span class="h-2 w-2 rounded-full" :class="{ 'bg-green-500': saveState === 'saved', 'bg-k-orange animate-pulse': saveState === 'saving', 'bg-k-red': saveState === 'offline' }"></span>
                <span x-text="{ saved: 'Tersimpan', saving: 'Menyimpan…', offline: 'Offline · jawaban disimpan di perangkat' }[saveState]"></span>
            </div>
            <div class="hidden items-center gap-1 md:flex">
                <button type="button" class="btn btn-secondary btn-sm" @click="zoom(-0.1)" aria-label="Perkecil huruf">A−</button>
                <button type="button" class="btn btn-secondary btn-sm" @click="zoom(0.1)" aria-label="Perbesar huruf">A+</button>
            </div>
            <template x-if="hasTimer">
                <div class="rounded-lg px-3 py-1.5 font-mono text-lg font-bold tabular-nums" :class="clockClass" role="timer" aria-label="Sisa waktu" x-text="clock"></div>
            </template>
            <button type="button" class="btn btn-secondary btn-sm xl:hidden" @click="navOpen = true">Soal <span x-text="(idx + 1) + '/' + total"></span></button>
            <button type="button" class="btn btn-primary btn-sm" @click="confirmOpen = true">Selesai</button>
        </div>
        <div class="flex items-center gap-1.5 px-3 pb-1 text-xs font-semibold sm:hidden" x-show="saveState !== 'saved'" x-cloak>
            <span class="h-2 w-2 rounded-full" :class="saveState === 'offline' ? 'bg-k-red' : 'bg-k-orange'"></span>
            <span x-text="saveState === 'offline' ? 'Offline · jawaban disimpan di perangkat' : 'Menyimpan…'"></span>
        </div>
        <div class="rainbow-bar"></div>
    </header>

    <div class="flex min-h-0 flex-1">
        {{-- Area soal --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 overflow-y-auto lg:overflow-hidden" x-ref="qtop">
                <div class="mx-auto grid h-full gap-3 p-3 sm:p-4" :class="q.stimulus ? 'lg:grid-cols-2 max-w-none' : 'max-w-3xl'">
                    <template x-if="q.stimulus">
                        <section class="card flex min-h-0 flex-col lg:h-full">
                            <div class="flex-none border-b border-slate-100 px-4 py-2 text-xs font-bold tracking-wide text-brand-700 uppercase">
                                Bacaan / stimulus · <span class="normal-case" x-text="q.stimulus.title"></span>
                            </div>
                            <div class="rich min-h-0 flex-1 overflow-y-auto p-4" x-ref="stimulus" x-html="q.stimulus.content" :key="'s' + q.stimulus.id"></div>
                        </section>
                    </template>
                    <section class="card flex min-h-0 flex-col lg:h-full">
                        <div class="flex flex-none items-center justify-between gap-2 border-b border-slate-100 px-4 py-2">
                            <div class="text-sm font-extrabold">Soal <span x-text="q.no"></span> <span class="font-normal text-slate-400">dari <span x-text="total"></span></span></div>
                            <span class="badge" :class="{ 'badge-gray': q.type === 'pg', 'badge-purple': q.type === 'mcma', 'badge-yellow': q.type === 'kategori' }"
                                  x-text="{ pg: 'Pilih satu jawaban', mcma: 'Pilih lebih dari satu jawaban', kategori: 'Tentukan untuk setiap pernyataan' }[q.type]"></span>
                        </div>
                        <div class="min-h-0 flex-1 overflow-y-auto p-4" x-ref="qarea">
                            <div class="rich" x-html="q.body"></div>

                            {{-- PG & MCMA --}}
                            <template x-if="q.type !== 'kategori'">
                                <div class="mt-4 space-y-2" :role="q.type === 'pg' ? 'radiogroup' : 'group'">
                                    <template x-for="(o, oi) in q.options" :key="o.id">
                                        <button type="button" class="choice w-full text-left" :class="isPicked(q, o.id) && 'is-picked'" @click="pick(q, o.id)"
                                                :role="q.type === 'pg' ? 'radio' : 'checkbox'" :aria-checked="isPicked(q, o.id)">
                                            <span class="choice-mark" :class="q.type === 'mcma' && 'square'" x-text="q.type === 'mcma' && isPicked(q, o.id) ? '✓' : String.fromCharCode(65 + oi)"></span>
                                            <span class="rich min-w-0 flex-1" x-html="o.content"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            {{-- PGK Kategori --}}
                            <template x-if="q.type === 'kategori'">
                                <div class="mt-4 table-wrap">
                                    <table class="table rounded-lg border border-slate-200 bg-white">
                                        <thead><tr><th>Pernyataan</th><template x-for="(l, li) in q.labels" :key="li"><th class="text-center" x-text="l"></th></template></tr></thead>
                                        <tbody>
                                            <template x-for="(o, oi) in q.options" :key="o.id">
                                                <tr>
                                                    <td class="rich" x-html="o.content"></td>
                                                    <template x-for="(l, li) in q.labels" :key="li">
                                                        <td class="text-center align-middle">
                                                            <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 transition"
                                                                    :class="catOf(q, o.id) === li ? 'border-brand-500 bg-brand-500 text-white' : 'border-slate-300 hover:border-brand-400'"
                                                                    @click="setCat(q, o.id, li)" role="radio" :aria-checked="catOf(q, o.id) === li" :aria-label="l">
                                                                <span x-show="catOf(q, o.id) === li">✓</span>
                                                            </button>
                                                        </td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                    <p class="mt-2 text-xs text-k-orange" x-show="isPartial(q)">Masih ada pernyataan yang belum dijawab.</p>
                                </div>
                            </template>

                            <button type="button" class="mt-4 text-xs font-semibold text-slate-500 hover:text-k-red" @click="clearAnswer(q)" x-show="isAnswered(q) || isPartial(q)">Hapus jawaban soal ini</button>
                        </div>
                    </section>
                </div>
            </div>

            {{-- Navigasi bawah --}}
            <footer class="flex flex-none items-center justify-between gap-2 border-t border-slate-200 bg-white px-3 py-2 sm:px-4">
                <button type="button" class="btn btn-secondary" @click="prev()" :disabled="idx === 0">← <span class="hidden sm:inline">Sebelumnya</span></button>
                <button type="button" class="btn" :class="flags[q.id] ? 'bg-k-orange text-white hover:bg-orange-600' : 'btn-secondary'" @click="toggleFlag(q)" :aria-pressed="!!flags[q.id]">
                    <span x-text="flags[q.id] ? '⚑ Ragu-ragu' : '⚐ Tandai ragu-ragu'"></span>
                </button>
                <button type="button" class="btn btn-primary" @click="idx === total - 1 ? (confirmOpen = true) : next()">
                    <span x-text="idx === total - 1 ? 'Selesai' : 'Berikutnya'"></span> <span x-show="idx < total - 1">→</span>
                </button>
            </footer>
        </div>

        {{-- Panel nomor soal (desktop) --}}
        <aside class="hidden w-72 flex-none overflow-y-auto border-l border-slate-200 bg-white p-4 xl:block">
            @include('student.partials.exam-nav')
        </aside>
    </div>

    {{-- Panel nomor soal (mobile/tablet) --}}
    <div x-show="navOpen" x-cloak class="fixed inset-0 z-40 xl:hidden" @keydown.escape.window="navOpen = false">
        <div class="absolute inset-0 bg-ink/40" @click="navOpen = false"></div>
        <div class="absolute inset-x-0 bottom-0 max-h-[80vh] overflow-y-auto rounded-t-2xl bg-white p-4 sm:inset-y-0 sm:right-0 sm:left-auto sm:w-80 sm:rounded-none">
            <div class="mb-3 flex items-center justify-between"><b>Daftar soal</b><button type="button" class="btn btn-ghost btn-sm" @click="navOpen = false">Tutup</button></div>
            @include('student.partials.exam-nav')
        </div>
    </div>

    {{-- Konfirmasi selesai --}}
    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" @keydown.escape.window="confirmOpen = false">
        <div class="absolute inset-0 bg-ink/50" @click="confirmOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6">
            <h2 class="text-lg font-extrabold">Kumpulkan jawaban?</h2>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-brand-50 p-2"><div class="text-2xl font-extrabold text-brand-700" x-text="answeredCount"></div><div class="text-xs">Dijawab</div></div>
                <div class="rounded-lg bg-orange-50 p-2"><div class="text-2xl font-extrabold text-k-orange" x-text="flaggedCount"></div><div class="text-xs">Ragu-ragu</div></div>
                <div class="rounded-lg bg-slate-100 p-2"><div class="text-2xl font-extrabold text-slate-700" x-text="unansweredCount"></div><div class="text-xs">Belum dijawab</div></div>
            </div>
            <p class="mt-3 text-sm text-slate-600" x-show="unansweredCount > 0 || flaggedCount > 0">Masih ada soal yang belum dijawab atau ditandai ragu-ragu. Setelah dikumpulkan, jawaban tidak bisa diubah.</p>
            <p class="mt-3 text-sm text-slate-600" x-show="unansweredCount === 0 && flaggedCount === 0">Semua soal sudah dijawab. Setelah dikumpulkan, jawaban tidak bisa diubah.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="btn btn-secondary" @click="confirmOpen = false">Kembali mengerjakan</button>
                <button type="button" class="btn btn-primary" @click="submit('manual')" :disabled="submitting" x-text="submitting ? 'Mengumpulkan…' : 'Ya, kumpulkan'"></button>
            </div>
        </div>
    </div>

    {{-- Layar saat mengumpulkan --}}
    <div x-show="submitting" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-white/90">
        <div class="text-center">
            <div class="mx-auto mb-3 h-10 w-10 animate-spin rounded-full border-4 border-brand-200 border-t-brand-500"></div>
            <div class="font-bold" x-text="left === 0 ? 'Waktu habis. Jawaban sedang dikumpulkan…' : 'Mengumpulkan jawaban…'"></div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Hasil · '.$package->title)

@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <a href="{{ $staffView ? route('reports.package', $package) : route('student.home') }}" class="text-sm font-semibold text-brand-700">← {{ $staffView ? 'Hasil paket' : 'Beranda' }}</a>
        <h1 class="page-title mt-1">{{ $package->title }}</h1>
        <p class="text-sm text-slate-500">{{ $attempt->user->name }} · {{ $package->modeLabel() }} · {{ $package->subject->name }} · percobaan {{ $attempt->attempt_no }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ $staffView ? route('reports.attempt.pdf', $attempt) : route('exam.pdf', $attempt) }}" class="btn btn-secondary">Unduh rapor PDF</a>
        @if(! $staffView && ! $package->isTryout() && $package->windowState() === 'open')
            <form method="post" action="{{ route('exam.start', $package) }}">@csrf<button class="btn btn-primary">Kerjakan lagi</button></form>
        @endif
    </div>
</div>
@include('partials.result-body')
@endsection

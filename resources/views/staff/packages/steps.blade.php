@php($steps = [1 => 'Pengaturan', 2 => 'Pilih soal', 3 => 'Peserta'])
<ol class="mb-5 flex flex-wrap items-center gap-2 text-sm">
    @foreach($steps as $n => $label)
        @php($href = isset($package) && $package->exists ? [1 => route('packages.edit', $package), 2 => route('packages.questions', $package), 3 => route('packages.students', $package)][$n] : null)
        <li class="flex items-center gap-2">
            <a @if($href) href="{{ $href }}" @endif @class(['flex items-center gap-2 rounded-full px-3 py-1 font-semibold',
                'bg-brand-500 text-white' => $n === $step, 'bg-white text-slate-600 border border-slate-200' => $n !== $step])>
                <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs {{ $n === $step ? 'bg-white text-brand-600' : 'bg-slate-100' }}">{{ $n }}</span>{{ $label }}
            </a>
            @if(! $loop->last)<span class="text-slate-300">→</span>@endif
        </li>
    @endforeach
</ol>

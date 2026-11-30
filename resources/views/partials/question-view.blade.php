{{--
  Tampilan soal (pratinjau / pembahasan).
  Param: $question (dengan options), $answer (opsional, jawaban siswa), $showKey (bool), $showStimulus (bool)
--}}
@php
    $showKey = $showKey ?? true;
    $answer = $answer ?? null;
    $picked = is_array($answer) && array_is_list($answer) ? array_map('intval', $answer) : [];
    $cats = is_array($answer) && ! array_is_list($answer) ? collect($answer)->mapWithKeys(fn ($v, $k) => [(int) $k => (int) $v])->all() : [];
@endphp
@if(($showStimulus ?? false) && $question->stimulus)
    <div class="mb-3 rounded-lg border border-brand-200 bg-brand-50/60 p-4">
        <div class="mb-1 text-xs font-bold tracking-wide text-brand-700 uppercase">Stimulus · {{ $question->stimulus->title }}</div>
        <div class="rich">{!! $question->stimulus->content !!}</div>
    </div>
@endif
<div class="rich">{!! $question->body !!}</div>

@if($question->type === 'kategori')
    <div class="table-wrap mt-3">
        <table class="table rounded-lg border border-slate-200">
            <thead><tr><th>Pernyataan</th>@foreach($question->labels() as $l)<th class="text-center">{{ $l }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach($question->options as $o)
                <tr>
                    <td class="rich">{!! $o->content !!}</td>
                    @foreach($question->labels() as $li => $l)
                        @php($isKey = $showKey && $o->correct_category === $li)
                        @php($isPick = array_key_exists($o->id, $cats) && $cats[$o->id] === $li)
                        <td class="text-center">
                            <span @class(['inline-flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold',
                                'border-green-600 bg-green-600 text-white' => $isKey && ($isPick || $answer === null),
                                'border-green-600 text-green-700' => $isKey && ! $isPick && $answer !== null,
                                'border-k-red bg-k-red text-white' => $isPick && ! $isKey && $showKey,
                                'border-brand-500 bg-brand-500 text-white' => $isPick && ! $showKey,
                                'border-slate-300' => ! $isKey && ! $isPick])>{{ $isKey ? '✓' : ($isPick ? '•' : '') }}</span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="mt-3 space-y-2">
        @foreach($question->options as $i => $o)
            @php($isKey = $showKey && $o->is_correct)
            @php($isPick = in_array($o->id, $picked, true))
            <div @class(['flex items-start gap-3 rounded-lg border p-3',
                    'border-green-500 bg-green-50' => $isKey,
                    'border-k-red bg-red-50' => $isPick && ! $isKey && $showKey,
                    'border-brand-500 bg-brand-50' => $isPick && ! $showKey,
                    'border-slate-200 bg-white' => ! $isKey && ! $isPick])>
                <span @class(['flex h-7 w-7 flex-none items-center justify-center border-2 text-xs font-bold',
                    'rounded-md' => $question->type === 'mcma', 'rounded-full' => $question->type !== 'mcma',
                    'border-green-600 bg-green-600 text-white' => $isKey,
                    'border-k-red bg-k-red text-white' => $isPick && ! $isKey && $showKey,
                    'border-slate-300 text-slate-600' => ! $isKey && ! ($isPick && $showKey)])>{{ chr(65 + $i) }}</span>
                <div class="rich min-w-0 flex-1">{!! $o->content !!}</div>
                @if($isPick && $answer !== null)<span class="badge badge-gray">Jawaban siswa</span>@endif
            </div>
        @endforeach
    </div>
@endif

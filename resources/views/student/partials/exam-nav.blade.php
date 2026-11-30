<div class="grid grid-cols-5 gap-2">
    <template x-for="(qq, i) in questions" :key="qq.id">
        <button type="button" class="nav-cell" :class="navClass(qq, i)" @click="go(i)" :aria-label="'Soal ' + (i + 1)" :aria-current="i === idx">
            <span x-text="i + 1"></span>
            <span x-show="qq.stimulus" class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full border border-white bg-k-purple" title="Soal grup"></span>
        </button>
    </template>
</div>
<div class="mt-4 space-y-1.5 text-xs text-slate-600">
    <div class="flex items-center gap-2"><span class="inline-block h-4 w-4 rounded bg-brand-500"></span> Sudah dijawab (<span x-text="answeredCount"></span>)</div>
    <div class="flex items-center gap-2"><span class="inline-block h-4 w-4 rounded bg-k-orange"></span> Ragu-ragu (<span x-text="flaggedCount"></span>)</div>
    <div class="flex items-center gap-2"><span class="inline-block h-4 w-4 rounded border border-slate-300 bg-white"></span> Belum dijawab (<span x-text="unansweredCount"></span>)</div>
    <div class="flex items-center gap-2"><span class="inline-block h-2.5 w-2.5 rounded-full bg-k-purple"></span> Soal grup (berbagi bacaan)</div>
</div>

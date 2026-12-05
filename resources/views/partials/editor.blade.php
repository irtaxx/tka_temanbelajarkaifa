{{-- Editor teks kaya. Param: $name | $bind (ekspresi JS nama field), $value | $valueJs (ekspresi JS), $small (bool) --}}
@pushOnce('head')
    @vite('resources/js/editor-entry.js')
@endPushOnce
@php($small = $small ?? false)
@php($valueJs = $valueJs ?? \Illuminate\Support\Js::from($value ?? ''))
<div class="editor-shell" x-data="richEditor({ value: {{ $valueJs }}, small: @js($small), uploadUrl: @js(route('upload.image')) })">
    <div class="editor-toolbar">
        <button type="button" :class="active('bold') && 'is-active'" @click="run('bold')" title="Tebal"><b>B</b></button>
        <button type="button" :class="active('italic') && 'is-active'" @click="run('italic')" title="Miring"><i>I</i></button>
        <button type="button" :class="active('underline') && 'is-active'" @click="run('underline')" title="Garis bawah"><u>U</u></button>
        <button type="button" :class="alineaOn() && 'is-active'" @click="run('alinea')" title="Alinea: baris pertama paragraf menjorok ke dalam">⇥ Alinea</button>
        @unless($small)
        <button type="button" :class="active('heading', { level: 3 }) && 'is-active'" @click="run('h3')" title="Judul">Judul</button>
        <button type="button" :class="active('bulletList') && 'is-active'" @click="run('bullet')" title="Daftar">• Daftar</button>
        <button type="button" :class="active('orderedList') && 'is-active'" @click="run('ordered')" title="Daftar bernomor">1. Daftar</button>
        <button type="button" :class="active('blockquote') && 'is-active'" @click="run('quote')" title="Kutipan">❝ Kutipan</button>
        <span class="sep"></span>
        <button type="button" @click="run('table')" title="Sisipkan tabel 3×3">▦ Tabel</button>
        <template x-if="inTable()">
            <span class="contents">
                <button type="button" @click="run('addRow')">+ Baris</button>
                <button type="button" @click="run('addCol')">+ Kolom</button>
                <button type="button" @click="run('delRow')">− Baris</button>
                <button type="button" @click="run('delCol')">− Kolom</button>
                <button type="button" @click="run('delTable')" class="text-k-red">Hapus tabel</button>
            </span>
        </template>
        @endunless
        <span class="sep"></span>
        <button type="button" @click="pickImage()" :disabled="uploading" title="Sisipkan gambar (JPG/PNG/WebP/GIF, maks. 2 MB)"><span x-text="uploading ? 'Mengunggah…' : '🖼 Gambar'"></span></button>
        <button type="button" :class="mathOpen && 'is-active'" @click="openMath()" title="Sisipkan rumus">∑ Rumus</button>
    </div>
    <div x-show="mathOpen" x-cloak class="space-y-2 border-b border-slate-200 bg-brand-50 p-3">
        <label class="text-xs font-semibold text-slate-700">Tulis rumus LaTeX, mis. <code>\frac{3}{4}</code>, <code>x^2</code>, <code>\sqrt{16}</code>, <code>\times</code></label>
        <input type="text" class="input font-mono" x-model="latex" @input="previewMath()" @keydown.enter.prevent="insertMath()" placeholder="\frac{a}{b}">
        <div class="no-math min-h-8 rounded bg-white px-3 py-2 text-center" x-ref="mathPreview"></div>
        <p class="error" x-show="mathError" x-text="mathError"></p>
        <div class="flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" @click="insertMath(false)">Sisipkan di baris</button>
            @unless($small)<button type="button" class="btn btn-secondary btn-sm" @click="insertMath(true)">Sisipkan sebagai blok</button>@endunless
        </div>
    </div>
    <div class="editor-content {{ $small ? 'small' : '' }}" x-ref="content"></div>
    <input type="file" class="hidden" x-ref="file" accept="image/png,image/jpeg,image/webp,image/gif" @change="uploadImage($event)">
    <textarea class="hidden" @isset($name) name="{{ $name }}" @endisset @isset($bind) :name="{{ $bind }}" @endisset x-model="html"></textarea>
</div>

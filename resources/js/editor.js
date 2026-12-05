import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';

/**
 * Alinea: baris pertama paragraf menjorok ke dalam.
 * Disimpan sebagai <p class="alinea">, sehingga lolos sanitasi dan tampil sama di semua halaman.
 */
const Alinea = Extension.create({
    name: 'alinea',
    addGlobalAttributes() {
        return [{
            types: ['paragraph'],
            attributes: {
                alinea: {
                    default: false,
                    parseHTML: (el) => el.classList.contains('alinea'),
                    renderHTML: (attrs) => (attrs.alinea ? { class: 'alinea' } : {}),
                },
            },
        }];
    },
    addCommands() {
        return {
            toggleAlinea: () => ({ editor, commands }) => {
                const on = !editor.getAttributes('paragraph').alinea;
                return commands.updateAttributes('paragraph', { alinea: on });
            },
        };
    },
});
import Image from '@tiptap/extension-image';
import { Table, TableRow, TableCell, TableHeader } from '@tiptap/extension-table';
import katex from 'katex';

const ALIGNS = ['left', 'center', 'right'];

/**
 * Gambar dengan ukuran & posisi yang bisa diatur.
 * Ukuran disimpan sebagai style="width: 50%" (persen dari lebar konten),
 * posisi sebagai class img-left / img-center / img-right.
 */
const SizedImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            width: {
                default: null,
                parseHTML: (el) => {
                    const w = el.style.width || '';
                    return /^\d{1,3}%$/.test(w) ? w : null;
                },
                renderHTML: (attrs) => (attrs.width ? { style: `width: ${attrs.width}` } : {}),
            },
            align: {
                default: 'center',
                parseHTML: (el) => ALIGNS.find((a) => el.classList.contains('img-' + a)) || 'center',
                renderHTML: (attrs) => ({ class: 'img-' + (ALIGNS.includes(attrs.align) ? attrs.align : 'center') }),
            },
        };
    },
});

/**
 * Editor teks kaya untuk soal/stimulus/pembahasan.
 * Rumus ditulis sebagai LaTeX di antara tanda $...$ dan dirender KaTeX saat ditampilkan.
 */
export function richEditor({ value = '', small = false, uploadUrl = '' } = {}) {
    let editor = null; // sengaja di luar state Alpine agar tidak di-proxy

    return {
        html: value || '',
        tick: 0,
        small,
        mathOpen: false,
        latex: '',
        mathError: '',
        uploading: false,

        init() {
            editor = new Editor({
                element: this.$refs.content,
                extensions: [
                    StarterKit.configure({ heading: { levels: [3] }, link: false }),
                    SizedImage.configure({ inline: false, allowBase64: false }),
                    Table.configure({ resizable: false }),
                    TableRow, TableHeader, TableCell,
                    Alinea,
                ],
                content: this.html,
                onUpdate: ({ editor: ed }) => {
                    this.html = ed.isEmpty ? '' : ed.getHTML();
                },
                onTransaction: () => { this.tick++; },
            });
        },

        destroy() { editor?.destroy(); },

        active(name, attrs = {}) { this.tick; return editor ? editor.isActive(name, attrs) : false; },
        inTable() { this.tick; return editor ? editor.isActive('table') : false; },
        alineaOn() { this.tick; return editor ? !!editor.getAttributes('paragraph').alinea : false; },

        /* ---------- pengaturan gambar ---------- */
        imageSelected() { this.tick; return editor ? editor.isActive('image') : false; },
        imageAttr(name) { this.tick; return editor ? editor.getAttributes('image')[name] : null; },
        /** Lebar dalam angka persen (untuk penggeser); null = ukuran asli. */
        imageWidth() { const w = this.imageAttr('width'); return w ? parseInt(w, 10) : null; },
        setImageWidth(pct) {
            if (!editor) return;
            const width = pct === null ? null : Math.min(100, Math.max(10, Math.round(pct))) + '%';
            editor.chain().updateAttributes('image', { width }).run();
        },
        setImageAlign(align) { editor?.chain().focus().updateAttributes('image', { align }).run(); },
        setImageAlt(alt) { editor?.chain().updateAttributes('image', { alt: alt.slice(0, 150) }).run(); },
        removeImage() { editor?.chain().focus().deleteSelection().run(); },

        run(action) {
            if (!editor) return;
            const c = editor.chain().focus();
            const map = {
                bold: () => c.toggleBold(),
                italic: () => c.toggleItalic(),
                underline: () => c.toggleUnderline(),
                h3: () => c.toggleHeading({ level: 3 }),
                bullet: () => c.toggleBulletList(),
                ordered: () => c.toggleOrderedList(),
                quote: () => c.toggleBlockquote(),
                alinea: () => c.toggleAlinea(),
                table: () => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }),
                addRow: () => c.addRowAfter(),
                addCol: () => c.addColumnAfter(),
                delRow: () => c.deleteRow(),
                delCol: () => c.deleteColumn(),
                delTable: () => c.deleteTable(),
                undo: () => c.undo(),
                redo: () => c.redo(),
            };
            (map[action] || (() => c))().run();
        },

        openMath() {
            this.mathOpen = !this.mathOpen;
            this.mathError = '';
            this.$nextTick(() => this.previewMath());
        },

        previewMath() {
            const el = this.$refs.mathPreview;
            if (!el) return;
            if (!this.latex.trim()) { el.textContent = 'Pratinjau rumus muncul di sini'; this.mathError = ''; return; }
            try {
                katex.render(this.latex, el, { throwOnError: true });
                this.mathError = '';
            } catch (e) {
                el.textContent = '';
                this.mathError = 'Rumus belum valid: ' + (e.message || '').replace('KaTeX parse error: ', '');
            }
        },

        insertMath(display = false) {
            if (!this.latex.trim() || !editor) return;
            const t = display ? `$$${this.latex}$$` : `$${this.latex}$`;
            editor.chain().focus().insertContent(t).run();
            this.latex = '';
            this.mathOpen = false;
        },

        pickImage() { this.$refs.file.click(); },

        async uploadImage(ev) {
            const file = ev.target.files?.[0];
            ev.target.value = '';
            if (!file || !editor) return;
            if (file.size > 2 * 1024 * 1024) { alert('Ukuran gambar maksimal 2 MB.'); return; }
            const fd = new FormData();
            fd.append('image', file);
            this.uploading = true;
            try {
                const res = await window.axios.post(uploadUrl, fd);
                editor.chain().focus().setImage({ src: res.data.url, alt: file.name }).run();
            } catch (e) {
                alert('Gagal mengunggah gambar. Pastikan file berformat JPG/PNG/WebP/GIF dan di bawah 2 MB.');
            } finally {
                this.uploading = false;
            }
        },
    };
}

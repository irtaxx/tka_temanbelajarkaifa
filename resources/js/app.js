import './bootstrap';
import Alpine from 'alpinejs';
import renderMathInElement from 'katex/contrib/auto-render';
import { cbt } from './cbt';

const MATH_DELIMS = [
    { left: '$$', right: '$$', display: true },
    { left: '\\[', right: '\\]', display: true },
    { left: '\\(', right: '\\)', display: false },
    { left: '$', right: '$', display: false },
];

/** Render rumus LaTeX di dalam elemen (dipakai di semua tampilan soal). */
window.renderMath = (el) => {
    if (!el) return;
    try {
        renderMathInElement(el, { delimiters: MATH_DELIMS, throwOnError: false, ignoredClasses: ['ProseMirror', 'no-math'] });
    } catch (e) { /* abaikan rumus rusak */ }
};

/** Chart.js dimuat hanya di halaman yang butuh grafik. */
window.loadChart = () => import('chart.js/auto').then((m) => m.default);

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.rich, [data-math]').forEach((el) => window.renderMath(el));
});

Alpine.data('cbt', cbt);

window.Alpine = Alpine;
Alpine.start();

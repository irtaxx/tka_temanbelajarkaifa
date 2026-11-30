// Dimuat hanya di halaman staf yang memakai editor soal (sebelum app.js menjalankan Alpine).
import { richEditor } from './editor';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('richEditor', richEditor);
});

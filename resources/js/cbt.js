/**
 * Mesin CBT sisi klien.
 * - Sisa waktu SELALU berasal dari server (deadline di DB); klien hanya menampilkan hitung mundur
 *   dan menyinkronkan ulang tiap 30 detik, jadi mengubah jam perangkat tidak berpengaruh.
 * - Setiap perubahan jawaban disimpan otomatis (debounce) + cadangan di localStorage.
 * - Saat waktu habis, sesi dikirim otomatis; server juga memfinalisasi sendiri lewat cron.
 */
export function cbt(cfg) {
    let timerId = null;
    let pingId = null;
    let saveTimer = null;
    let endAt = null;

    return {
        questions: cfg.questions,
        answers: cfg.answers || {},
        flags: cfg.flags || {},
        idx: 0,
        left: cfg.remaining,
        hasTimer: cfg.remaining !== null,
        pending: {},
        saving: false,
        online: true,
        confirmOpen: false,
        navOpen: false,
        submitting: false,
        fontScale: 1,

        init() {
            this.restoreBackup();
            const start = parseInt(new URLSearchParams(location.search).get('no') || '1', 10) - 1;
            if (start >= 0 && start < this.questions.length) this.idx = start;
            if (this.hasTimer) {
                endAt = Date.now() + this.left * 1000;
                timerId = setInterval(() => this.tick(), 1000);
            }
            pingId = setInterval(() => this.ping(), 30000);
            window.addEventListener('online', () => { this.online = true; this.flush(); });
            window.addEventListener('offline', () => { this.online = false; });
            window.addEventListener('beforeunload', (e) => {
                if (Object.keys(this.pending).length && !this.submitting) { e.preventDefault(); e.returnValue = ''; }
            });
            this.$watch('idx', () => this.afterRender());
            this.afterRender();
            // Kirim cadangan yang belum tersinkron dari kunjungan sebelumnya
            if (Object.keys(this.pending).length) this.flush();
        },

        get q() { return this.questions[this.idx]; },
        get total() { return this.questions.length; },

        afterRender() {
            this.$nextTick(() => {
                window.renderMath(this.$refs.stimulus);
                window.renderMath(this.$refs.qarea);
                this.$refs.qtop?.scrollIntoView({ block: 'nearest' });
            });
        },

        go(i) { if (i >= 0 && i < this.total) { this.idx = i; this.navOpen = false; } },
        next() { this.go(this.idx + 1); },
        prev() { this.go(this.idx - 1); },

        /* ---------- jawaban ---------- */
        ans(qid) { return this.answers[qid]; },
        isPicked(q, optId) {
            const a = this.ans(q.id);
            return Array.isArray(a) && a.includes(optId);
        },
        catOf(q, optId) {
            const a = this.ans(q.id);
            return a && !Array.isArray(a) && a[optId] !== undefined ? a[optId] : null;
        },
        pick(q, optId) {
            if (q.type === 'pg') {
                this.answers[q.id] = [optId];
            } else {
                const cur = Array.isArray(this.ans(q.id)) ? [...this.ans(q.id)] : [];
                const i = cur.indexOf(optId);
                i >= 0 ? cur.splice(i, 1) : cur.push(optId);
                this.answers[q.id] = cur;
            }
            this.changed(q.id);
        },
        setCat(q, optId, cat) {
            const cur = this.ans(q.id) && !Array.isArray(this.ans(q.id)) ? { ...this.ans(q.id) } : {};
            cur[optId] = cat;
            this.answers[q.id] = cur;
            this.changed(q.id);
        },
        clearAnswer(q) {
            this.answers[q.id] = q.type === 'kategori' ? {} : [];
            this.changed(q.id);
        },
        toggleFlag(q) {
            this.flags[q.id] = !this.flags[q.id];
            this.changed(q.id);
        },
        isAnswered(q) {
            const a = this.ans(q.id);
            if (!a) return false;
            if (q.type === 'kategori') return q.options.every((o) => a[o.id] !== undefined && a[o.id] !== null);
            return Array.isArray(a) && a.length > 0;
        },
        isPartial(q) {
            const a = this.ans(q.id);
            return q.type === 'kategori' && a && !Array.isArray(a) && Object.keys(a).length > 0 && !this.isAnswered(q);
        },
        navClass(q, i) {
            let c = this.flags[q.id] ? 'nav-flagged' : (this.isAnswered(q) ? 'nav-answered' : 'nav-empty');
            if (i === this.idx) c += ' nav-current';
            return c;
        },
        get answeredCount() { return this.questions.filter((q) => this.isAnswered(q)).length; },
        get flaggedCount() { return this.questions.filter((q) => this.flags[q.id]).length; },
        get unansweredCount() { return this.total - this.answeredCount; },

        /* ---------- penyimpanan ---------- */
        changed(qid) {
            this.pending[qid] = true;
            this.backup();
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => this.flush(), 500);
        },
        backup() {
            try { localStorage.setItem(cfg.storageKey, JSON.stringify({ answers: this.answers, flags: this.flags, pending: this.pending })); } catch (e) { /* abaikan */ }
        },
        restoreBackup() {
            try {
                const raw = JSON.parse(localStorage.getItem(cfg.storageKey) || 'null');
                if (!raw || !raw.pending) return;
                for (const qid of Object.keys(raw.pending)) {
                    if (raw.answers && qid in raw.answers) this.answers[qid] = raw.answers[qid];
                    if (raw.flags && qid in raw.flags) this.flags[qid] = raw.flags[qid];
                    this.pending[qid] = true;
                }
            } catch (e) { /* abaikan */ }
        },
        async flush() {
            if (this.saving) return;
            const ids = Object.keys(this.pending);
            if (!ids.length) return;
            this.saving = true;
            try {
                for (const qid of ids) {
                    const a = this.answers[qid];
                    await window.axios.post(cfg.saveUrl, {
                        question_id: Number(qid),
                        answer: a === undefined ? null : a,
                        flagged: !!this.flags[qid],
                    });
                    delete this.pending[qid];
                }
                this.online = true;
                this.backup();
            } catch (e) {
                if (e.response && e.response.status === 409) { this.goResult(); return; }
                this.online = false;
                setTimeout(() => this.flush(), 4000);
            } finally {
                this.saving = false;
            }
            if (Object.keys(this.pending).length && this.online) this.flush();
        },
        get saveState() {
            if (!this.online) return 'offline';
            if (this.saving || Object.keys(this.pending).length) return 'saving';
            return 'saved';
        },

        /* ---------- waktu ---------- */
        tick() {
            this.left = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
            if (this.left <= 0) { clearInterval(timerId); this.submit('timeout'); }
        },
        async ping() {
            try {
                const res = await window.axios.get(cfg.pingUrl);
                this.online = true;
                if (res.data.status !== 'ongoing') { this.goResult(); return; }
                if (res.data.remaining !== null) endAt = Date.now() + res.data.remaining * 1000;
            } catch (e) { this.online = false; }
        },
        get clock() {
            if (this.left === null) return '';
            const h = Math.floor(this.left / 3600), m = Math.floor((this.left % 3600) / 60), s = this.left % 60;
            const pad = (n) => String(n).padStart(2, '0');
            return (h ? h + ':' : '') + pad(m) + ':' + pad(s);
        },
        get clockClass() {
            if (this.left === null) return '';
            if (this.left <= 60) return 'bg-k-red text-white animate-pulse';
            if (this.left <= 300) return 'bg-k-orange text-white';
            return 'bg-brand-50 text-brand-800';
        },

        /* ---------- selesai ---------- */
        async submit(reason = 'manual') {
            if (this.submitting) return;
            this.submitting = true;
            clearInterval(pingId);
            try { await this.flush(); } catch (e) { /* tetap kirim */ }
            try {
                await window.axios.post(cfg.submitUrl, { reason });
            } catch (e) { /* server tetap memfinalisasi saat waktu habis */ }
            try { localStorage.removeItem(cfg.storageKey); } catch (e) { /* abaikan */ }
            this.goResult();
        },
        goResult() {
            this.submitting = true;
            window.location.href = cfg.resultUrl;
        },

        zoom(d) { this.fontScale = Math.min(1.4, Math.max(0.9, +(this.fontScale + d).toFixed(2))); },
    };
}

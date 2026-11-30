<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Question;
use App\Models\Stimulus;
use App\Models\Subject;
use App\Models\Subtopic;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data PROTOTIPE. Matriks Materi/Sub Materi di sini hanya contoh dan akan diganti
 * dengan Lampiran 1 resmi lewat menu "Matriks Asesmen".
 *
 * Akun contoh (ubah setelah deploy!):
 *   admin   / admin12345
 *   tentor  / tentor12345
 *   siswasd1, siswasd2, siswasmp1, siswasmp2 / siswa12345
 */
class DatabaseSeeder extends Seeder
{
    private array $sub = [];

    public function run(): void
    {
        $admin = User::create(['name' => 'Admin Kaifa', 'username' => 'admin', 'role' => 'admin', 'password' => 'admin12345']);
        $tentor = User::create(['name' => 'Kak Rina (Tentor)', 'username' => 'tentor', 'role' => 'tentor', 'password' => 'tentor12345']);
        $students = collect([
            ['Aisyah Putri', 'siswasd1', 'SD', '6A'],
            ['Bima Saputra', 'siswasd2', 'SD', '6B'],
            ['Citra Lestari', 'siswasmp1', 'SMP', '9A'],
            ['Dimas Pratama', 'siswasmp2', 'SMP', '9B'],
        ])->map(fn ($s) => User::create([
            'name' => $s[0], 'username' => $s[1], 'role' => 'siswa', 'jenjang' => $s[2], 'kelas' => $s[3],
            'sekolah' => 'Sekolah Contoh', 'password' => 'siswa12345',
        ]));

        $bind = Subject::create(['code' => 'BIND', 'name' => 'Bahasa Indonesia dan Literasi', 'sort' => 1]);
        $mat = Subject::create(['code' => 'MAT', 'name' => 'Matematika dan Numerasi', 'sort' => 2]);

        $matrix = [
            ['SD', $bind, [
                'Teks Sastra' => ['Memahami isi teks', 'Menginterpretasi dan mengintegrasikan', 'Mengevaluasi dan merefleksi'],
                'Teks Informasi' => ['Memahami isi teks', 'Menginterpretasi dan mengintegrasikan', 'Mengevaluasi dan merefleksi'],
            ]],
            ['SMP', $bind, [
                'Teks Sastra' => ['Memahami isi teks', 'Menginterpretasi dan mengintegrasikan', 'Mengevaluasi dan merefleksi'],
                'Teks Informasi' => ['Memahami isi teks', 'Menginterpretasi dan mengintegrasikan', 'Mengevaluasi dan merefleksi'],
            ]],
            ['SD', $mat, [
                'Bilangan' => ['Operasi bilangan cacah', 'Pecahan', 'KPK dan FPB'],
                'Geometri dan Pengukuran' => ['Bangun datar', 'Bangun ruang', 'Satuan pengukuran'],
                'Data' => ['Penyajian data', 'Ukuran pemusatan'],
            ]],
            ['SMP', $mat, [
                'Bilangan' => ['Bilangan bulat dan rasional', 'Perbandingan', 'Pangkat dan akar'],
                'Aljabar' => ['Persamaan linear', 'Fungsi', 'Pola bilangan'],
                'Geometri dan Pengukuran' => ['Teorema Pythagoras', 'Bangun ruang sisi datar'],
                'Data dan Peluang' => ['Statistika', 'Peluang'],
            ]],
        ];
        foreach ($matrix as [$jenjang, $subject, $topics]) {
            $ti = 0;
            foreach ($topics as $topicName => $subs) {
                $topic = Topic::create(['subject_id' => $subject->id, 'jenjang' => $jenjang, 'name' => $topicName, 'sort' => ++$ti]);
                foreach ($subs as $si => $s) {
                    $st = Subtopic::create(['topic_id' => $topic->id, 'name' => $s, 'sort' => $si + 1]);
                    $this->sub["$jenjang|{$subject->code}|$topicName|$s"] = $st;
                }
            }
        }

        $this->seedSdMath($mat, $tentor);
        $this->seedSdBind($bind, $tentor);
        $this->seedSmpMath($mat, $tentor);
        $this->seedSmpBind($bind, $tentor);

        // Paket contoh
        $make = function (string $title, string $jenjang, Subject $subject, string $mode, array $extra = []) use ($admin, $students) {
            $qs = Question::where('jenjang', $jenjang)->where('subject_id', $subject->id)->orderBy('id')->get();
            $p = Package::create(array_merge([
                'title' => $title, 'jenjang' => $jenjang, 'subject_id' => $subject->id, 'mode' => $mode,
                'duration_minutes' => 75, 'target_questions' => $qs->count(), 'is_published' => true,
                'shuffle_questions' => $mode === 'tryout', 'shuffle_options' => $mode === 'tryout',
                'use_timer' => $mode === 'tryout', 'created_by' => $admin->id,
                'description' => 'Paket contoh untuk prototipe (soal dummy).',
            ], $extra));
            $p->subtopics()->sync($qs->pluck('subtopic_id')->unique()->all());
            $p->questions()->sync($qs->values()->mapWithKeys(fn ($q, $i) => [$q->id => ['position' => $i + 1]])->all());
            $p->students()->sync($students->where('jenjang', $jenjang)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['assigned_at' => now()]])->all());

            return $p;
        };
        $make('Try Out 1 – Matematika SD', 'SD', $mat, 'tryout', ['starts_at' => now()->subDay(), 'ends_at' => now()->addDays(14)]);
        $make('Try Out 1 – Bahasa Indonesia SD', 'SD', $bind, 'tryout', ['starts_at' => now()->subDay(), 'ends_at' => now()->addDays(14)]);
        $make('Latihan Matematika SD', 'SD', $mat, 'latihan');
        $make('Try Out 1 – Matematika SMP', 'SMP', $mat, 'tryout', ['starts_at' => now()->subDay(), 'ends_at' => now()->addDays(14)]);
        $make('Try Out 1 – Bahasa Indonesia SMP', 'SMP', $bind, 'tryout', ['starts_at' => now()->subDay(), 'ends_at' => now()->addDays(14)]);
        $make('Latihan Bahasa Indonesia SMP', 'SMP', $bind, 'latihan');
    }

    /* ------------------------------------------------------------------ */

    private function q(string $key, string $type, string $body, array $options, string $explanation, User $by, ?Stimulus $stim = null, int $stimOrder = 0, ?array $labels = null): Question
    {
        [$jenjang, $code] = explode('|', $key);
        $st = $this->sub[$key];
        $q = Question::create([
            'jenjang' => $jenjang,
            'subject_id' => Subject::where('code', $code)->value('id'),
            'subtopic_id' => $st->id,
            'stimulus_id' => $stim?->id,
            'stimulus_order' => $stimOrder,
            'type' => $type,
            'body' => $body,
            'explanation' => $explanation,
            'category_labels' => $type === 'kategori' ? ($labels ?? ['Benar', 'Salah']) : null,
            'created_by' => $by->id,
        ]);
        foreach ($options as $i => [$text, $key2]) {
            $q->options()->create([
                'sort' => $i + 1,
                'content' => $text,
                'is_correct' => $type !== 'kategori' && $key2 === true,
                'correct_category' => $type === 'kategori' ? (int) $key2 : null,
            ]);
        }

        return $q;
    }

    private function seedSdMath(Subject $mat, User $t): void
    {
        $k = fn ($topic, $sub) => "SD|MAT|$topic|$sub";
        $this->q($k('Bilangan', 'Operasi bilangan cacah'), 'pg',
            '<p>Hasil dari $245 + 378 - 129$ adalah ...</p>',
            [['484', false], ['494', true], ['504', false], ['514', false]],
            '<p>$245 + 378 = 623$, lalu $623 - 129 = 494$.</p>', $t);
        $this->q($k('Bilangan', 'Operasi bilangan cacah'), 'pg',
            '<p>Ibu membeli 6 kotak kue. Setiap kotak berisi 24 kue. Kue tersebut dibagikan sama rata kepada 8 tetangga. Banyak kue yang diterima setiap tetangga adalah ...</p>',
            [['16 kue', false], ['18 kue', true], ['20 kue', false], ['24 kue', false]],
            '<p>Total kue $6 \\times 24 = 144$. Dibagi 8: $144 : 8 = 18$ kue.</p>', $t);
        $this->q($k('Bilangan', 'Pecahan'), 'pg',
            '<p>Hasil dari $\\frac{3}{4} + \\frac{2}{3}$ adalah ...</p>',
            [['$\\frac{5}{7}$', false], ['$\\frac{17}{12}$', true], ['$\\frac{5}{12}$', false], ['$\\frac{6}{7}$', false]],
            '<p>Samakan penyebut: $\\frac{9}{12} + \\frac{8}{12} = \\frac{17}{12}$.</p>', $t);
        $this->q($k('Bilangan', 'Pecahan'), 'mcma',
            '<p>Pilih <strong>semua</strong> pecahan yang nilainya sama dengan $\\frac{1}{2}$.</p>',
            [['$\\frac{2}{4}$', true], ['$\\frac{3}{5}$', false], ['$\\frac{5}{10}$', true], ['$0{,}5$', true], ['$\\frac{4}{6}$', false]],
            '<p>$\\frac{2}{4}$, $\\frac{5}{10}$, dan $0{,}5$ semuanya senilai $\\frac{1}{2}$.</p>', $t);
        $this->q($k('Bilangan', 'KPK dan FPB'), 'pg',
            '<p>Lampu merah menyala setiap 6 detik dan lampu hijau setiap 8 detik. Jika keduanya menyala bersamaan sekarang, keduanya akan menyala bersamaan lagi setelah ... detik.</p>',
            [['14', false], ['24', true], ['36', false], ['48', false]],
            '<p>KPK dari 6 dan 8 adalah 24.</p>', $t);
        $this->q($k('Bilangan', 'KPK dan FPB'), 'kategori',
            '<p>Tentukan apakah setiap pernyataan berikut <strong>Benar</strong> atau <strong>Salah</strong>.</p>',
            [['FPB dari 12 dan 18 adalah 6.', 0], ['KPK dari 4 dan 10 adalah 40.', 1], ['FPB dari 15 dan 25 adalah 5.', 0]],
            '<p>FPB(12,18)=6 ✔, KPK(4,10)=20 bukan 40 ✘, FPB(15,25)=5 ✔.</p>', $t);
        $this->q($k('Geometri dan Pengukuran', 'Bangun datar'), 'pg',
            '<p>Sebuah persegi panjang memiliki panjang 12 cm dan lebar 7 cm. Luasnya adalah ...</p>',
            [['38 cm²', false], ['76 cm²', false], ['84 cm²', true], ['96 cm²', false]],
            '<p>Luas $= p \\times l = 12 \\times 7 = 84$ cm².</p>', $t);
        $this->q($k('Geometri dan Pengukuran', 'Bangun ruang'), 'mcma',
            '<p>Pilih semua pernyataan yang benar tentang kubus.</p>',
            [['Memiliki 6 sisi berbentuk persegi', true], ['Memiliki 8 titik sudut', true], ['Memiliki 10 rusuk', false], ['Semua rusuknya sama panjang', true]],
            '<p>Kubus: 6 sisi persegi, 8 titik sudut, 12 rusuk sama panjang.</p>', $t);
        $this->q($k('Geometri dan Pengukuran', 'Satuan pengukuran'), 'pg',
            '<p>$2{,}5$ km $+ 750$ m $= \\dots$ m</p>',
            [['775', false], ['3.250', true], ['2.575', false], ['3.000', false]],
            '<p>$2{,}5$ km $= 2.500$ m, ditambah 750 m $= 3.250$ m.</p>', $t);

        $stim = Stimulus::create([
            'code' => 'SD-MAT-DATA-1', 'jenjang' => 'SD', 'subject_id' => $mat->id, 'title' => 'Data penjualan buku',
            'content' => '<p>Tabel berikut menunjukkan jumlah buku yang terjual di toko “Pena Ceria” selama lima hari.</p>'
                .'<table><tbody><tr><th>Hari</th><th>Senin</th><th>Selasa</th><th>Rabu</th><th>Kamis</th><th>Jumat</th></tr>'
                .'<tr><td>Buku terjual</td><td>12</td><td>15</td><td>9</td><td>15</td><td>19</td></tr></tbody></table>',
            'created_by' => $t->id,
        ]);
        $this->q($k('Data', 'Penyajian data'), 'pg', '<p>Pada hari apa penjualan buku paling sedikit?</p>',
            [['Senin', false], ['Rabu', true], ['Kamis', false], ['Jumat', false]],
            '<p>Rabu hanya 9 buku, paling sedikit.</p>', $t, $stim, 1);
        $this->q($k('Data', 'Ukuran pemusatan'), 'pg', '<p>Rata-rata buku yang terjual per hari adalah ...</p>',
            [['13', false], ['14', true], ['15', false], ['16', false]],
            '<p>$(12+15+9+15+19) : 5 = 70 : 5 = 14$.</p>', $t, $stim, 2);
        $this->q($k('Data', 'Ukuran pemusatan'), 'kategori', '<p>Tentukan kesesuaian setiap pernyataan dengan data pada tabel.</p>',
            [['Modus data penjualan adalah 15.', 0], ['Selisih penjualan tertinggi dan terendah adalah 8.', 1], ['Total penjualan lima hari adalah 70 buku.', 0]],
            '<p>Modus 15 ✔. Selisih $19-9=10$, bukan 8 ✘. Total 70 ✔.</p>', $t, $stim, 3, ['Sesuai', 'Tidak Sesuai']);
    }

    private function seedSdBind(Subject $bind, User $t): void
    {
        $k = fn ($topic, $sub) => "SD|BIND|$topic|$sub";
        $s1 = Stimulus::create([
            'code' => 'SD-BIND-SASTRA-1', 'jenjang' => 'SD', 'subject_id' => $bind->id, 'title' => 'Cerita: Layang-Layang Raka',
            'content' => '<p><strong>Layang-Layang Raka</strong></p>'
                .'<p>Sore itu angin bertiup kencang. Raka berlari ke lapangan membawa layang-layang biru buatannya sendiri. Sudah tiga hari ia merakitnya dari bambu dan kertas minyak sisa.</p>'
                .'<p>Saat layang-layang mulai naik, benangnya tiba-tiba putus. Layang-layang itu melayang jauh dan tersangkut di pohon mangga milik Pak Darto. Raka ragu, karena Pak Darto dikenal galak.</p>'
                .'<p>Dengan memberanikan diri, Raka mengetuk pintu dan meminta izin. Ternyata Pak Darto tersenyum dan membantunya mengambil layang-layang dengan galah panjang. “Lain kali periksa dulu benangmu, ya,” kata Pak Darto.</p>'
                .'<p>Raka pulang dengan hati lega. Ia belajar bahwa kita tidak boleh menilai orang hanya dari kabar yang beredar.</p>',
            'created_by' => $t->id,
        ]);
        $this->q($k('Teks Sastra', 'Memahami isi teks'), 'pg', '<p>Mengapa layang-layang Raka tersangkut di pohon mangga?</p>',
            [['Angin berhenti bertiup', false], ['Benang layang-layang putus', true], ['Raka melepaskannya', false], ['Layang-layang rusak', false]],
            '<p>Paragraf kedua: “benangnya tiba-tiba putus”.</p>', $t, $s1, 1);
        $this->q($k('Teks Sastra', 'Menginterpretasi dan mengintegrasikan'), 'pg', '<p>Sifat Pak Darto yang sebenarnya menurut cerita adalah ...</p>',
            [['Galak dan pemarah', false], ['Ramah dan suka menolong', true], ['Pelit', false], ['Pendiam', false]],
            '<p>Pak Darto tersenyum dan membantu Raka, berbeda dari kabar bahwa ia galak.</p>', $t, $s1, 2);
        $this->q($k('Teks Sastra', 'Mengevaluasi dan merefleksi'), 'mcma', '<p>Pilih <strong>semua</strong> pesan moral yang sesuai dengan cerita.</p>',
            [['Jangan menilai orang dari kabar yang beredar', true], ['Beranilah meminta izin dengan sopan', true], ['Bermain layang-layang itu berbahaya', false], ['Periksa peralatan sebelum digunakan', true]],
            '<p>Tiga pesan tersirat dari tindakan Raka dan nasihat Pak Darto.</p>', $t, $s1, 3);
        $this->q($k('Teks Sastra', 'Memahami isi teks'), 'kategori', '<p>Tentukan apakah pernyataan berikut Benar atau Salah berdasarkan cerita.</p>',
            [['Raka membuat layang-layang selama tiga hari.', 0], ['Layang-layang Raka berwarna merah.', 1], ['Pak Darto mengambil layang-layang dengan galah.', 0]],
            '<p>Warna layang-layang adalah biru.</p>', $t, $s1, 4);

        $s2 = Stimulus::create([
            'code' => 'SD-BIND-INFO-1', 'jenjang' => 'SD', 'subject_id' => $bind->id, 'title' => 'Teks: Manfaat Sarapan',
            'content' => '<p><strong>Manfaat Sarapan bagi Pelajar</strong></p>'
                .'<p>Sarapan memberikan energi setelah tubuh berpuasa sepanjang malam. Anak yang sarapan cenderung lebih mudah berkonsentrasi di kelas.</p>'
                .'<p>Menu sarapan yang baik mengandung karbohidrat, protein, serta buah atau sayur. Contohnya nasi, telur, dan pisang. Sebaliknya, makanan yang terlalu manis membuat tubuh cepat lapar kembali.</p>',
            'created_by' => $t->id,
        ]);
        $this->q($k('Teks Informasi', 'Memahami isi teks'), 'pg', '<p>Gagasan utama paragraf pertama adalah ...</p>',
            [['Sarapan membantu energi dan konsentrasi', true], ['Menu sarapan harus mahal', false], ['Makanan manis menyehatkan', false], ['Anak tidak perlu sarapan', false]],
            '<p>Paragraf pertama membahas energi dan konsentrasi.</p>', $t, $s2, 1);
        $this->q($k('Teks Informasi', 'Menginterpretasi dan mengintegrasikan'), 'mcma', '<p>Pilih semua menu yang sesuai dengan contoh sarapan baik dalam teks.</p>',
            [['Nasi', true], ['Telur', true], ['Donat cokelat', false], ['Pisang', true]],
            '<p>Teks menyebut nasi, telur, dan pisang.</p>', $t, $s2, 2);
        $this->q($k('Teks Informasi', 'Mengevaluasi dan merefleksi'), 'pg',
            '<p>Kalimat manakah yang merupakan <em>opini</em>?</p>',
            [['Sarapan memberikan energi setelah tubuh berpuasa.', false], ['Nasi mengandung karbohidrat.', false], ['Sarapan nasi goreng adalah sarapan paling enak.', true], ['Pisang termasuk buah.', false]],
            '<p>“Paling enak” adalah penilaian pribadi.</p>', $t);
    }

    private function seedSmpMath(Subject $mat, User $t): void
    {
        $k = fn ($topic, $sub) => "SMP|MAT|$topic|$sub";
        $this->q($k('Bilangan', 'Bilangan bulat dan rasional'), 'pg', '<p>Hasil dari $-12 + 5 \\times (-3) - (-8)$ adalah ...</p>',
            [['$-19$', true], ['$29$', false], ['$-35$', false], ['$5$', false]],
            '<p>$5 \\times (-3) = -15$; $-12 - 15 + 8 = -19$.</p>', $t);
        $this->q($k('Bilangan', 'Perbandingan'), 'pg', '<p>Perbandingan uang Ani dan Budi adalah $3 : 5$. Jika jumlah uang mereka Rp240.000, uang Budi adalah ...</p>',
            [['Rp90.000', false], ['Rp120.000', false], ['Rp150.000', true], ['Rp180.000', false]],
            '<p>Budi $= \\frac{5}{8} \\times 240.000 = 150.000$.</p>', $t);
        $this->q($k('Bilangan', 'Pangkat dan akar'), 'mcma', '<p>Pilih semua bentuk yang nilainya sama dengan $16$.</p>',
            [['$2^4$', true], ['$4^2$', true], ['$\\sqrt{256}$', true], ['$8^2$', false]],
            '<p>$2^4=16$, $4^2=16$, $\\sqrt{256}=16$, $8^2=64$.</p>', $t);
        $this->q($k('Aljabar', 'Persamaan linear'), 'pg', '<p>Nilai $x$ yang memenuhi $3x - 7 = 2x + 5$ adalah ...</p>',
            [['$-12$', false], ['$2$', false], ['$12$', true], ['$-2$', false]],
            '<p>$3x - 2x = 5 + 7$, sehingga $x = 12$.</p>', $t);
        $this->q($k('Aljabar', 'Fungsi'), 'kategori', '<p>Diketahui $f(x) = 2x - 3$. Tentukan Benar atau Salah.</p>',
            [['$f(4) = 5$', 0], ['$f(0) = 3$', 1], ['$f(-1) = -5$', 0]],
            '<p>$f(4)=5$ ✔; $f(0)=-3$ ✘; $f(-1)=-5$ ✔.</p>', $t);
        $this->q($k('Aljabar', 'Pola bilangan'), 'pg', '<p>Suku ke-10 dari barisan $3, 7, 11, 15, \\dots$ adalah ...</p>',
            [['39', true], ['40', false], ['43', false], ['35', false]],
            '<p>$U_n = 3 + (n-1) \\times 4$, $U_{10} = 3 + 36 = 39$.</p>', $t);
        $this->q($k('Geometri dan Pengukuran', 'Teorema Pythagoras'), 'pg', '<p>Segitiga siku-siku memiliki sisi siku-siku 9 cm dan 12 cm. Panjang sisi miringnya adalah ...</p>',
            [['13 cm', false], ['15 cm', true], ['17 cm', false], ['21 cm', false]],
            '<p>$\\sqrt{9^2 + 12^2} = \\sqrt{225} = 15$ cm.</p>', $t);
        $stim = Stimulus::create([
            'code' => 'SMP-MAT-PELUANG-1', 'jenjang' => 'SMP', 'subject_id' => $mat->id, 'title' => 'Kotak kelereng',
            'content' => '<p>Sebuah kotak berisi kelereng dengan rincian sebagai berikut.</p>'
                .'<table><tbody><tr><th>Warna</th><th>Banyak</th></tr><tr><td>Merah</td><td>6</td></tr><tr><td>Biru</td><td>4</td></tr><tr><td>Kuning</td><td>10</td></tr></tbody></table>'
                .'<p>Satu kelereng diambil secara acak.</p>',
            'created_by' => $t->id,
        ]);
        $this->q($k('Data dan Peluang', 'Peluang'), 'pg', '<p>Peluang terambil kelereng biru adalah ...</p>',
            [['$\\frac{1}{5}$', true], ['$\\frac{1}{4}$', false], ['$\\frac{2}{5}$', false], ['$\\frac{1}{2}$', false]],
            '<p>$\\frac{4}{20} = \\frac{1}{5}$.</p>', $t, $stim, 1);
        $this->q($k('Data dan Peluang', 'Statistika'), 'mcma', '<p>Pilih semua pernyataan yang benar berdasarkan data.</p>',
            [['Banyak seluruh kelereng 20', true], ['Kelereng kuning setengah dari seluruh kelereng', true], ['Kelereng merah lebih sedikit dari biru', false]],
            '<p>Total 20, kuning 10 (setengah), merah 6 > biru 4.</p>', $t, $stim, 2);
    }

    private function seedSmpBind(Subject $bind, User $t): void
    {
        $k = fn ($topic, $sub) => "SMP|BIND|$topic|$sub";
        $s = Stimulus::create([
            'code' => 'SMP-BIND-INFO-1', 'jenjang' => 'SMP', 'subject_id' => $bind->id, 'title' => 'Teks: Sampah Plastik di Laut',
            'content' => '<p><strong>Sampah Plastik di Laut</strong></p>'
                .'<p>Setiap tahun, jutaan ton sampah plastik berakhir di laut. Plastik membutuhkan ratusan tahun untuk terurai dan dapat pecah menjadi mikroplastik yang termakan ikan.</p>'
                .'<p>Beberapa sekolah mulai menerapkan gerakan “Bawa Botol Sendiri”. Gerakan ini mengurangi pembelian air kemasan di kantin hingga 40 persen dalam satu semester.</p>'
                .'<p>Meski begitu, gerakan semacam ini perlu dukungan kebijakan pemerintah agar dampaknya lebih luas.</p>',
            'created_by' => $t->id,
        ]);
        $this->q($k('Teks Informasi', 'Memahami isi teks'), 'pg', '<p>Berapa penurunan pembelian air kemasan setelah gerakan “Bawa Botol Sendiri”?</p>',
            [['14 persen', false], ['40 persen', true], ['50 persen', false], ['Tidak disebutkan', false]],
            '<p>Paragraf kedua menyebut 40 persen.</p>', $t, $s, 1);
        $this->q($k('Teks Informasi', 'Menginterpretasi dan mengintegrasikan'), 'kategori', '<p>Tentukan apakah pernyataan berikut sesuai dengan isi teks.</p>',
            [['Plastik dapat terurai dalam beberapa bulan.', 1], ['Mikroplastik dapat termakan ikan.', 0], ['Penulis menganggap gerakan sekolah sudah cukup tanpa kebijakan pemerintah.', 1]],
            '<p>Plastik butuh ratusan tahun; penulis menyebut perlunya dukungan kebijakan.</p>', $t, $s, 2, ['Sesuai', 'Tidak Sesuai']);
        $this->q($k('Teks Informasi', 'Mengevaluasi dan merefleksi'), 'pg', '<p>Tujuan penulis menulis teks tersebut adalah ...</p>',
            [['Menghibur pembaca', false], ['Menginformasikan masalah sampah plastik dan upaya mengatasinya', true], ['Mempromosikan air kemasan', false], ['Menceritakan pengalaman pribadi', false]],
            '<p>Teks memaparkan masalah dan contoh solusi.</p>', $t, $s, 3);

        $this->q($k('Teks Sastra', 'Menginterpretasi dan mengintegrasikan'), 'pg',
            '<p>Bacalah kutipan puisi berikut.</p><blockquote><p>Embun pagi menyapa daun<br>berbisik pelan tentang harapan<br>matahari datang tanpa ragu<br>membuka hari yang baru</p></blockquote><p>Suasana yang tergambar dalam puisi tersebut adalah ...</p>',
            [['Sedih dan muram', false], ['Tenang dan penuh harapan', true], ['Tegang', false], ['Marah', false]],
            '<p>Diksi “harapan” dan “hari yang baru” menggambarkan suasana tenang dan optimis.</p>', $t);
        $this->q($k('Teks Sastra', 'Mengevaluasi dan merefleksi'), 'mcma',
            '<p>Pilih semua majas personifikasi.</p>',
            [['Embun pagi menyapa daun', true], ['Matahari datang tanpa ragu', true], ['Wajahnya pucat seperti kapas', false], ['Angin berbisik di telingaku', true]],
            '<p>Personifikasi memberi sifat manusia pada benda: menyapa, datang tanpa ragu, berbisik.</p>', $t);
    }
}

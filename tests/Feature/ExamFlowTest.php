<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Package;
use App\Models\Question;
use App\Models\User;
use App\Services\AttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function student(): User
    {
        return User::where('username', 'siswasd1')->first();
    }

    private function tryout(): Package
    {
        return Package::where('title', 'Try Out 1 – Matematika SD')->first();
    }

    /** Jawaban benar untuk satu soal, dalam format yang dikirim browser. */
    private function correctAnswer(Question $q): array
    {
        return $q->type === 'kategori'
            ? $q->options->mapWithKeys(fn ($o) => [(string) $o->id => $o->correct_category])->all()
            : $q->options->where('is_correct', true)->pluck('id')->values()->all();
    }

    public function test_login_redirects_by_role(): void
    {
        $this->post('/login', ['username' => 'siswasd1', 'password' => 'siswa12345'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertRedirect(route('student.home'));
        $this->get(route('student.home'))->assertOk()->assertSee('Try Out 1 – Matematika SD');
        $this->get(route('questions.index'))->assertForbidden();
    }

    public function test_wrong_password_rejected(): void
    {
        $this->post('/login', ['username' => 'siswasd1', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_full_tryout_all_correct_scores_100_and_cannot_retake(): void
    {
        $user = $this->student();
        $pkg = $this->tryout();
        $this->actingAs($user)->post(route('exam.start', $pkg))->assertRedirect();
        $attempt = Attempt::where('user_id', $user->id)->firstOrFail();

        // Halaman ujian tidak membocorkan kunci jawaban
        $page = $this->get(route('exam.take', $attempt))->assertOk()->getContent();
        $this->assertStringNotContainsString('is_correct', $page);
        $this->assertStringNotContainsString('correct_category', $page);

        foreach (Question::with('options')->whereIn('id', $attempt->question_order)->get() as $q) {
            $this->postJson(route('exam.answer', $attempt), ['question_id' => $q->id, 'answer' => $this->correctAnswer($q), 'flagged' => false])
                ->assertOk();
        }
        $this->postJson(route('exam.submit', $attempt))->assertOk();
        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertSame('100.00', (string) $attempt->score);
        $this->assertSame($attempt->total_questions, $attempt->correct_count);

        // Try Out hanya sekali
        $this->post(route('exam.start', $pkg));
        $this->assertSame(1, Attempt::where('user_id', $user->id)->where('package_id', $pkg->id)->count());

        // Pembahasan Try Out belum dibuka → tidak tampil ke siswa
        $this->get(route('exam.result', $attempt))->assertOk()->assertSee('Pembahasan Try Out ini belum dibuka');
        $pkg->update(['explanation_released' => true]);
        $this->get(route('exam.result', $attempt))->assertOk()->assertSee('Soal 1');
    }

    public function test_scoring_rules_are_all_or_nothing(): void
    {
        $mcma = Question::with('options')->where('type', 'mcma')->first();
        $keys = $mcma->options->where('is_correct', true)->pluck('id')->values()->all();
        $wrong = $mcma->options->where('is_correct', false)->pluck('id')->first();
        $this->assertTrue($mcma->isCorrect($keys));
        $this->assertTrue($mcma->isCorrect(array_reverse($keys)));
        $this->assertFalse($mcma->isCorrect(array_slice($keys, 0, 1)), 'Sebagian kunci = salah');
        $this->assertFalse($mcma->isCorrect([...$keys, $wrong]), 'Kunci + opsi salah = salah');

        $kat = Question::with('options')->where('type', 'kategori')->first();
        $ans = $kat->options->mapWithKeys(fn ($o) => [$o->id => $o->correct_category])->all();
        $this->assertTrue($kat->isCorrect($ans));
        $first = array_key_first($ans);
        $bad = $ans;
        $bad[$first] = $ans[$first] === 0 ? 1 : 0;
        $this->assertFalse($kat->isCorrect($bad), 'Satu baris salah = salah');
        unset($ans[$first]);
        $this->assertFalse($kat->isCorrect($ans), 'Baris kosong = salah');

        $pg = Question::with('options')->where('type', 'pg')->first();
        $this->assertTrue($pg->isCorrect($pg->options->where('is_correct', true)->pluck('id')->all()));
        $this->assertFalse($pg->isCorrect(null));
    }

    public function test_server_timer_blocks_late_answers_and_auto_submits(): void
    {
        $user = $this->student();
        $pkg = $this->tryout();
        $this->actingAs($user)->post(route('exam.start', $pkg));
        $attempt = Attempt::where('user_id', $user->id)->firstOrFail();
        $qid = $attempt->question_order[0];

        // Mundurkan deadline seolah waktu sudah habis
        $attempt->update(['deadline_at' => now()->subMinute()]);
        $this->postJson(route('exam.answer', $attempt), ['question_id' => $qid, 'answer' => []])->assertStatus(409);
        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertSame('timeout', $attempt->submit_reason);
    }

    public function test_cron_finalizes_expired_attempts(): void
    {
        $user = $this->student();
        $this->actingAs($user)->post(route('exam.start', $this->tryout()));
        Attempt::query()->update(['deadline_at' => now()->subMinutes(2)]);
        $this->artisan('ujian:finalisasi')->assertSuccessful();
        $this->assertSame(0, Attempt::where('status', 'ongoing')->count());
    }

    public function test_package_not_open_yet_cannot_start(): void
    {
        $pkg = $this->tryout();
        $pkg->update(['starts_at' => now()->addDay()]);
        $this->actingAs($this->student())->post(route('exam.start', $pkg))->assertRedirect(route('exam.show', $pkg));
        $this->assertSame(0, Attempt::count());
    }

    public function test_student_cannot_open_other_students_attempt_or_unassigned_package(): void
    {
        $this->actingAs($this->student())->post(route('exam.start', $this->tryout()));
        $attempt = Attempt::firstOrFail();
        $other = User::where('username', 'siswasd2')->first();
        $this->actingAs($other)->get(route('exam.take', $attempt))->assertNotFound();

        $smpPkg = Package::where('jenjang', 'SMP')->first();
        $this->actingAs($this->student())->get(route('exam.show', $smpPkg))->assertNotFound();
    }

    public function test_group_questions_stay_together_when_shuffled(): void
    {
        $pkg = $this->tryout();
        $this->assertTrue($pkg->shuffle_questions);
        $attempt = app(AttemptService::class)->start($pkg, $this->student());
        $stim = Question::whereIn('id', $attempt->question_order)->pluck('stimulus_id', 'id');
        $positions = collect($attempt->question_order)->filter(fn ($id) => $stim[$id])->keys()->values();
        $this->assertSame(range($positions->first(), $positions->last()), $positions->all(), 'Butir soal grup harus berurutan');
    }

    public function test_staff_pages_render(): void
    {
        // isi satu sesi agar halaman laporan punya data
        $this->actingAs($this->student())->post(route('exam.start', $this->tryout()));
        $attempt = Attempt::firstOrFail();
        app(AttemptService::class)->submit($attempt);

        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin);
        $pkg = $this->tryout();
        foreach ([
            route('staff.dashboard'), route('questions.index'), route('questions.create'), route('questions.show', Question::first()),
            route('questions.edit', Question::first()), route('stimuli.index'), route('stimuli.create'), route('packages.index'),
            route('packages.create'), route('packages.edit', $pkg), route('packages.questions', $pkg), route('packages.students', $pkg),
            route('reports.package', $pkg), route('reports.items', $pkg), route('reports.attempt', $attempt), route('students.index'),
            route('students.show', $attempt->user), route('matrix.index'), route('users.index'), route('users.create'), route('users.import'),
            route('questions.import'), route('questions.used'), route('system.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('reports.export', $pkg))->assertOk()->assertDownload();
        $this->get(route('reports.attempt.pdf', $attempt))->assertOk();
        $this->get(route('questions.template'))->assertOk();
        $this->get(route('users.template'))->assertOk();
        // Halaman Cek Sistem: tes Excel & PDF harus berhasil di lingkungan yang sehat
        $this->get(route('system.index', ['tes' => 1]))->assertOk()->assertSee('✓ Excel (.xlsx)', false)->assertSee('✓ PDF', false)->assertDontSee('✗ Excel', false);
        // Kategori capaian sudah tidak ditampilkan
        $this->get(route('reports.attempt', $attempt))->assertOk()->assertDontSee('Istimewa')->assertDontSee('Memadai');

        $tentor = User::where('username', 'tentor')->first();
        $this->actingAs($tentor)->get(route('users.index'))->assertForbidden();
        $this->actingAs($tentor)->get(route('reports.package', $pkg))->assertOk();
    }

    public function test_bank_soal_split_into_new_and_used(): void
    {
        $admin = User::where('username', 'admin')->first();
        $unused = Question::whereDoesntHave('packages')->first()
            ?? tap(Question::first()->replicate(['created_at', 'updated_at']))->save();
        $used = Question::whereHas('packages')->latest('id')->first(); // halaman pertama (urut terbaru)

        $link = fn ($q) => 'href="'.route('questions.show', $q).'"';
        $this->actingAs($admin)->get(route('questions.index'))->assertOk()
            ->assertSee($link($unused), false)->assertDontSee($link($used), false);
        $this->get(route('questions.used'))->assertOk()
            ->assertSee($link($used), false)->assertDontSee($link($unused), false);
    }

    public function test_deploy_command_is_safe_to_repeat(): void
    {
        $users = User::count();
        $this->artisan('tka:deploy')->assertSuccessful();
        $this->artisan('tka:deploy')->assertSuccessful();
        $this->assertSame($users, User::count(), 'Data contoh tidak boleh diisi ulang bila database sudah berisi');
    }

    public function test_deploy_publishes_subdomain_folder(): void
    {
        $target = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tka-publik-'.uniqid();
        mkdir($target.'/uploads', 0777, true);
        file_put_contents($target.'/uploads/gambar-lama.png', 'x');

        $this->artisan('tka:deploy', ['--publik' => $target])->assertSuccessful();

        $index = file_get_contents($target.'/index.php');
        $this->assertStringContainsString(var_export(base_path(), true), $index);
        $this->assertStringContainsString('usePublicPath(__DIR__)', $index);
        $this->assertFileExists($target.'/.htaccess');
        $this->assertFileExists($target.'/build/manifest.json');
        $this->assertFileExists($target.'/images/logo-kaifa.png');
        $this->assertFileExists($target.'/uploads/gambar-lama.png', 'Gambar upload lama tidak boleh hilang');

        \Illuminate\Support\Facades\File::deleteDirectory($target);
    }

    public function test_question_crud_keeps_option_ids(): void
    {
        $admin = User::where('username', 'admin')->first();
        $q = Question::with('options')->where('type', 'pg')->first();
        $ids = $q->options->pluck('id')->all();
        $options = $q->options->map(fn ($o) => ['id' => $o->id, 'content' => $o->content, 'correct' => $o->is_correct ? 1 : ''])->all();

        $this->actingAs($admin)->put(route('questions.update', $q), [
            'jenjang' => $q->jenjang, 'subject_id' => $q->subject_id, 'subtopic_id' => $q->subtopic_id, 'type' => 'pg',
            'body' => '<p class="alinea">Diubah $1+1$</p><p class="jahat" style="color:red">x</p><script>alert(1)</script>'
                .'<img src="/uploads/a.png" alt="grafik" style="width: 40%; position: fixed" class="img-right jahat">',
            'explanation' => '', 'options' => $options,
        ])->assertRedirect();
        $q->refresh()->load('options');
        $this->assertSame($ids, $q->options->pluck('id')->all());
        $this->assertStringNotContainsString('<script', $q->body);
        $this->assertStringContainsString('<p class="alinea">', $q->body, 'Alinea harus tersimpan');
        $this->assertStringNotContainsString('jahat', $q->body);
        $this->assertStringNotContainsString('color', $q->body);
        // Ukuran & posisi gambar tersimpan; properti CSS lain dibuang
        $this->assertMatchesRegularExpression('/<img[^>]*style="width:\s*40%;?"/', $q->body);
        $this->assertStringContainsString('class="img-right"', $q->body);
        $this->assertStringNotContainsString('position', $q->body);

        // PG dengan dua kunci ditolak
        $options[1]['correct'] = 1;
        $options[0]['correct'] = 1;
        $this->put(route('questions.update', $q), [
            'jenjang' => $q->jenjang, 'subject_id' => $q->subject_id, 'subtopic_id' => $q->subtopic_id, 'type' => 'pg',
            'body' => '<p>x</p>', 'options' => $options,
        ])->assertSessionHasErrors('options');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mata Uji: Bahasa Indonesia & Literasi, Matematika & Numerasi
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Materi (per jenjang per mata uji)
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('jenjang', 3);
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['subject_id', 'jenjang']);
        });

        // Sub Materi
        Schema::create('subtopics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Stimulus bersama untuk soal grup
        Schema::create('stimuli', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->nullable()->unique();
            $table->string('jenjang', 3);
            $table->foreignId('subject_id')->constrained();
            $table->string('title');
            $table->longText('content');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang', 3);
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('subtopic_id')->constrained();
            $table->foreignId('stimulus_id')->nullable()->constrained('stimuli')->nullOnDelete();
            $table->unsignedSmallInteger('stimulus_order')->default(0);
            $table->string('type', 10); // pg | mcma | kategori
            $table->longText('body');
            $table->longText('explanation')->nullable();
            $table->json('category_labels')->nullable(); // kategori: ["Benar","Salah"]
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenjang', 'subject_id']);
        });

        // Opsi PG/MCMA, atau baris pernyataan untuk PGK Kategori
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->text('content');
            $table->boolean('is_correct')->default(false);           // pg / mcma
            $table->unsignedTinyInteger('correct_category')->nullable(); // kategori: index label
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('jenjang', 3);
            $table->foreignId('subject_id')->constrained();
            $table->string('mode', 10)->default('tryout'); // tryout | latihan
            $table->unsignedSmallInteger('duration_minutes')->default(75);
            $table->unsignedSmallInteger('target_questions')->default(30);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->boolean('use_timer')->default(true); // latihan boleh tanpa timer
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('explanation_released')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('package_subtopic', function (Blueprint $table) {
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subtopic_id')->constrained()->cascadeOnDelete();
            $table->primary(['package_id', 'subtopic_id']);
        });

        Schema::create('package_question', function (Blueprint $table) {
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['package_id', 'question_id']);
        });

        Schema::create('package_user', function (Blueprint $table) {
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->primary(['package_id', 'user_id']);
        });

        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_no')->default(1);
            $table->string('status', 12)->default('ongoing'); // ongoing | submitted
            $table->dateTime('started_at');
            $table->dateTime('deadline_at')->nullable(); // null = tanpa timer
            $table->dateTime('submitted_at')->nullable();
            $table->string('submit_reason', 12)->nullable(); // manual | timeout
            $table->json('question_order');
            $table->json('option_order')->nullable();
            $table->unsignedSmallInteger('total_questions')->default(0);
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamps();
            $table->index(['package_id', 'user_id']);
            $table->index(['status', 'deadline_at']);
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
            $table->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        foreach (['attempt_answers', 'attempts', 'package_user', 'package_question', 'package_subtopic', 'packages',
                     'question_options', 'questions', 'stimuli', 'subtopics', 'topics', 'subjects'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

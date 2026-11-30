<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public const TYPES = [
        'pg' => 'PG',
        'mcma' => 'PGK MCMA',
        'kategori' => 'PGK Kategori',
    ];

    protected $fillable = [
        'jenjang', 'subject_id', 'subtopic_id', 'stimulus_id', 'stimulus_order', 'type',
        'body', 'explanation', 'category_labels', 'created_by',
    ];

    protected function casts(): array
    {
        return ['category_labels' => 'array'];
    }

    public function subject() { return $this->belongsTo(Subject::class); }
    public function subtopic() { return $this->belongsTo(Subtopic::class); }
    public function stimulus() { return $this->belongsTo(Stimulus::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function options()
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort')->orderBy('id');
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class)->withPivot('position');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function labels(): array
    {
        return $this->category_labels ?: ['Benar', 'Salah'];
    }

    /** Kunci jawaban dalam bentuk yang sama dengan jawaban siswa. */
    public function answerKey(): array
    {
        $opts = $this->options;

        return match ($this->type) {
            'pg', 'mcma' => $opts->where('is_correct', true)->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all(),
            'kategori' => $opts->mapWithKeys(fn ($o) => [(string) $o->id => (int) $o->correct_category])->all(),
            default => [],
        };
    }

    /** Skoring all-or-nothing untuk semua tipe soal. */
    public function isCorrect($answer): bool
    {
        if ($answer === null || $answer === [] || $answer === '') {
            return false;
        }
        $key = $this->answerKey();

        if (in_array($this->type, ['pg', 'mcma'], true)) {
            $given = collect((array) $answer)->map(fn ($v) => (int) $v)->unique()->sort()->values()->all();

            return $given === $key && count($key) > 0;
        }

        if ($this->type === 'kategori') {
            $given = collect((array) $answer)->mapWithKeys(fn ($v, $k) => [(string) $k => $v === null ? null : (int) $v]);
            foreach ($key as $optId => $cat) {
                if (! $given->has($optId) || $given[$optId] !== $cat) {
                    return false;
                }
            }

            return count($key) > 0;
        }

        return false;
    }

    public function plainExcerpt(int $len = 110): string
    {
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $this->body)))));

        return \Illuminate\Support\Str::limit($text, $len);
    }
}

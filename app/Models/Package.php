<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public const MODES = ['tryout' => 'Try Out', 'latihan' => 'Latihan'];

    protected $fillable = [
        'title', 'description', 'jenjang', 'subject_id', 'mode', 'duration_minutes', 'target_questions',
        'shuffle_questions', 'shuffle_options', 'use_timer', 'starts_at', 'ends_at', 'is_published',
        'explanation_released', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'use_timer' => 'boolean',
            'is_published' => 'boolean',
            'explanation_released' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function subject() { return $this->belongsTo(Subject::class); }

    public function subtopics()
    {
        return $this->belongsToMany(Subtopic::class);
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class)->withPivot('position')->orderByPivot('position');
    }

    public function students()
    {
        return $this->belongsToMany(User::class)->withPivot('assigned_at');
    }

    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }

    public function isTryout(): bool { return $this->mode === 'tryout'; }

    public function modeLabel(): string { return self::MODES[$this->mode] ?? $this->mode; }

    public function hasTimer(): bool
    {
        return $this->isTryout() || $this->use_timer;
    }

    /** Status jadwal: upcoming | open | closed */
    public function windowState(): string
    {
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return 'upcoming';
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return 'closed';
        }

        return 'open';
    }

    /** Pembahasan boleh dilihat siswa? Latihan: langsung. Try Out: dibuka manual oleh tentor. */
    public function explanationVisible(): bool
    {
        return ! $this->isTryout() || $this->explanation_released;
    }
}

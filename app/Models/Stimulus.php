<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stimulus extends Model
{
    protected $table = 'stimuli';

    protected $fillable = ['code', 'jenjang', 'subject_id', 'title', 'content', 'created_by'];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('stimulus_order')->orderBy('id');
    }
}

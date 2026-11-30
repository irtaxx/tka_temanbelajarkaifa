<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = ['code', 'name', 'sort'];

    public function topics()
    {
        return $this->hasMany(Topic::class)->orderBy('sort')->orderBy('id');
    }
}

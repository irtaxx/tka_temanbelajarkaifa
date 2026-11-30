<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Admin Bimbel', 'tentor' => 'Tentor', 'siswa' => 'Siswa'];

    protected $fillable = [
        'name', 'username', 'email', 'role', 'jenjang', 'kelas', 'sekolah', 'is_active', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isTentor(): bool { return $this->role === 'tentor'; }
    public function isSiswa(): bool { return $this->role === 'siswa'; }
    public function isStaff(): bool { return in_array($this->role, ['admin', 'tentor'], true); }

    public function roleLabel(): string { return self::ROLES[$this->role] ?? $this->role; }

    public function packages()
    {
        return $this->belongsToMany(Package::class)->withPivot('assigned_at');
    }

    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }
}

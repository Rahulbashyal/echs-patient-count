<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const DEPARTMENTS = [
        'medical' => 'Medical',
        'dental' => 'Dental',
        'lab' => 'Laboratory',
        'physio' => 'Physiotherapy',
        'pharmacy' => 'Pharmacy',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'department',
        'designation',
        'active',
        'sort_order',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function scopeStaff(Builder $query): void
    {
        $query->where('role', self::ROLE_STAFF);
    }

    public function scopeAdmins(Builder $query): void
    {
        $query->where('role', self::ROLE_ADMIN);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function departmentLabel(): string
    {
        return self::departmentLabelFor($this->department);
    }

    public function homeRoute(): string
    {
        return $this->isAdmin() ? route('admin.dashboard') : route('panel');
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }

    public static function departmentLabelFor(?string $department): string
    {
        return self::DEPARTMENTS[$department] ?? 'General';
    }
}

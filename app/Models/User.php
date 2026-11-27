<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'otp',
        'is_verified',
        'is_admin',
        'is_super_admin',
        'is_active',
        'can_login',
        'can_create_blogs',
        'last_login_at',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'otp',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'can_login' => 'boolean',
            'can_create_blogs' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Relationship: An author user has one author profile.
     */
    public function authorProfile()
    {
        return $this->hasOne(\App\Models\AuthorProfile::class, 'user_id');
    }

    /**
     * Check if admin has a complete author profile.
     */
    public function hasCompleteProfile(): bool
    {
        return $this->authorProfile && $this->authorProfile->isComplete();
    }

    /**
     * Get missing mandatory profile fields for blog creation.
     */
    public function getMissingProfileFields(): array
    {
        if (!$this->authorProfile) {
            return [
                'full_name' => 'Full Name',
                'title' => 'Professional Title',
                'bio' => 'Short Biography',
                'avatar' => 'Profile Photo',
                'social' => 'GitHub or LinkedIn URL (at least one)',
            ];
        }

        return $this->authorProfile->missingFields();
    }

    /**
     * Check if user is Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) ($this->is_super_admin || $this->email === config('site.contact.email') || $this->id === 9);
    }

    /**
     * Check if user is allowed to log in.
     */
    public function canLogin(): bool
    {
        return ($this->is_active ?? true) && (bool) ($this->can_login ?? true);
    }

    /**
     * Check if user is allowed to create blogs. Super Admin always retains permission.
     */
    public function canCreateBlogs(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) ($this->can_create_blogs ?? true);
    }

    /**
     * Check if user is the last active Super Admin.
     */
    public function isLastActiveSuperAdmin(): bool
    {
        if (!$this->isSuperAdmin() || !($this->is_active ?? true) || !($this->can_login ?? true)) {
            return false;
        }

        $activeSuperAdminCount = self::where(function ($q) {
            $q->where('is_super_admin', true)
              ->orWhere('email', config('site.contact.email'))
              ->orWhere('id', 9);
        })->where('is_active', true)
          ->where('can_login', true)
          ->count();

        return $activeSuperAdminCount <= 1;
    }

    /**
     * Check if account is active and verified.
     */
    public function isActive(): bool
    {
        return ($this->is_active ?? true) && ($this->is_verified ?? true);
    }
}
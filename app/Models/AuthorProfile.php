<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuthorProfile extends Model
{
    use HasFactory;

    protected $table = 'author_profiles';

    protected $fillable = [
        'user_id',
        'full_name',
        'title',
        'bio',
        'avatar',
        'github_url',
        'linkedin_url',
        'twitter_url',
        'website_url',
    ];

    /**
     * Relationship: Profile belongs to User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Check if author profile contains all mandatory fields for publishing.
     * Required: Full Name, Professional Title, Short Bio, Profile Photo, and at least one social link (GitHub or LinkedIn).
     */
    public function isComplete(): bool
    {
        return !empty(trim((string) $this->full_name))
            && !empty(trim((string) $this->title))
            && !empty(trim((string) $this->bio))
            && !empty(trim((string) $this->avatar))
            && (!empty(trim((string) $this->github_url)) || !empty(trim((string) $this->linkedin_url)));
    }

    /**
     * Return list of human-readable missing mandatory fields.
     */
    public function missingFields(): array
    {
        $missing = [];

        if (empty(trim((string) $this->full_name))) {
            $missing['full_name'] = 'Full Name';
        }

        if (empty(trim((string) $this->title))) {
            $missing['title'] = 'Professional Title';
        }

        if (empty(trim((string) $this->bio))) {
            $missing['bio'] = 'Short Biography';
        }

        if (empty(trim((string) $this->avatar))) {
            $missing['avatar'] = 'Profile Photo';
        }

        if (empty(trim((string) $this->github_url)) && empty(trim((string) $this->linkedin_url))) {
            $missing['social'] = 'GitHub or LinkedIn URL (at least one)';
        }

        return $missing;
    }

    /**
     * Resolve public URL for author avatar.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar)) {
            return null;
        }

        if (Str::startsWith($this->avatar, ['http://', 'https://', '/'])) {
            return $this->avatar;
        }

        return asset('uploads/authors/' . $this->avatar);
    }
}

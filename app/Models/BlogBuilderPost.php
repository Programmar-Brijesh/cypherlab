<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Support\Str;

class BlogBuilderPost extends Model
{
    use HasFactory, SoftDeletes;

    // Explicitly define the table since the name is a bit unique
    protected $table = 'blog_builder_posts';

    protected $appends = ['featured_image_url'];

    // Mass assignable attributes
    protected $fillable = [
        'user_id',
        'created_by',
        'author_id',
        'author_name',
        'author_title',
        'author_bio',
        'author_avatar',
        'author_github',
        'author_linkedin',
        'title',
        'slug',
        'category_id',
        'excerpt',
        'html',
        'css',
        'js',
        'featured_image',
        'seo_title',
        'meta_description',
        'canonical_url',
        'og_image',
        'keywords',
        'reading_time',
        'schema_type',
        'settings',
        'is_featured',
        'status',
        'published_at',
    ];

    // Cast attributes to native PHP types
    protected $casts = [
        'settings' => 'array', // Automatically serializes/deserializes JSON
        'is_featured' => 'boolean',
        'reading_time' => 'integer',
        'published_at' => 'datetime',
    ];

    public function getFeaturedImageUrlAttribute()
    {
        if (empty($this->featured_image)) {
            return null;
        }

        if (Str::startsWith($this->featured_image, ['http://', 'https://', '/'])) {
            return $this->featured_image;
        }

        return asset('uploads/blog/' . $this->featured_image);
    }

    /**
     * Get featured image alt text from settings or fallback to post title.
     */
    public function getFeaturedImageAltAttribute(): string
    {
        if (is_array($this->settings) && !empty($this->settings['alt_text'])) {
            return (string) $this->settings['alt_text'];
        }

        return (string) $this->title;
    }

    public function getEstimatedReadingTimeAttribute(): int
    {
        if (!empty($this->reading_time) && (int) $this->reading_time > 0) {
            return (int) $this->reading_time;
        }

        $wordCount = str_word_count(strip_tags((string) ($this->html ?? $this->excerpt ?? '')));
        return max(1, (int) ceil($wordCount / 200));
    }

    /**
     * Resolve a validated, safe canonical URL for the post.
     * 
     * Rules:
     * 1. If canonical_url is empty, return canonical route('blog.show', $this->slug).
     * 2. If canonical_url is an external URL (syndication/original publisher on another domain),
     *    preserve it as legitimate cross-domain canonical.
     * 3. If canonical_url is an internal URL (matching cypherlab.in, www.cypherlab.in, or current host):
     *    - It MUST point to /blog/{this->slug}.
     *    - If it points to an internal tool, legacy /article/, or mismatched slug, reject it
     *      and safely fall back to route('blog.show', $this->slug).
     * 4. Enforce HTTPS and non-WWW consistency.
     */
    public function resolveCanonicalUrl(): string
    {
        $defaultCanonical = route('blog.show', $this->slug);
        $custom = trim((string) ($this->attributes['canonical_url'] ?? ''));

        if (empty($custom)) {
            return $defaultCanonical;
        }

        // Validate as full URL
        if (!filter_var($custom, FILTER_VALIDATE_URL)) {
            return $defaultCanonical;
        }

        $parsed = parse_url($custom);
        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = strtolower($parsed['host'] ?? '');
        $path = $parsed['path'] ?? '/';

        // Check if this URL belongs to the internal site
        $internalHosts = [
            'cypherlab.in',
            'www.cypherlab.in',
            'localhost',
            '127.0.0.1',
        ];
        $appHost = strtolower(parse_url((string) config('app.url'), PHP_URL_HOST) ?? '');
        if ($appHost) {
            $internalHosts[] = $appHost;
        }

        $isInternal = in_array($host, $internalHosts, true);

        if ($isInternal) {
            // Internal URLs must point to /blog/
            if (!Str::startsWith($path, '/blog/')) {
                return $defaultCanonical;
            }

            // Slug must match this post's slug
            $pathSlug = basename($path);
            if ($pathSlug !== $this->slug) {
                return $defaultCanonical;
            }

            // Standardize to https://cypherlab.in/blog/{slug} in production
            if ($host === 'cypherlab.in' || $host === 'www.cypherlab.in') {
                return 'https://cypherlab.in/blog/' . $this->slug;
            }

            return route('blog.show', $this->slug);
        }

        // Legitimate external canonical URL (e.g. Medium, Dev.to syndication)
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $defaultCanonical;
        }

        return $custom;
    }

    /**
     * Audit the status of the database canonical_url without hiding errors.
     * Returns a structured report of whether the database value is clean,
     * legacy, broken, or tool-polluted.
     */
    public function getCanonicalAuditStatus(): array
    {
        $raw = trim((string) ($this->attributes['canonical_url'] ?? ''));

        if (empty($raw)) {
            return [
                'status' => 'clean_default',
                'is_valid' => true,
                'resolved' => $this->resolveCanonicalUrl(),
                'issue' => null,
            ];
        }

        if (!filter_var($raw, FILTER_VALIDATE_URL)) {
            return [
                'status' => 'invalid_syntax',
                'is_valid' => false,
                'resolved' => $this->resolveCanonicalUrl(),
                'issue' => 'Malformed URL syntax',
            ];
        }

        $parsed = parse_url($raw);
        $host = strtolower($parsed['host'] ?? '');
        $path = $parsed['path'] ?? '/';
        $scheme = strtolower($parsed['scheme'] ?? '');

        if (in_array($host, ['cypherlab.in', 'www.cypherlab.in', 'localhost', '127.0.0.1'], true)) {
            if (Str::startsWith($path, ['/image-compressor', '/tools/']) || !Str::startsWith($path, ['/blog/', '/article/'])) {
                return [
                    'status' => 'tool_reference',
                    'is_valid' => false,
                    'resolved' => $this->resolveCanonicalUrl(),
                    'issue' => 'Internal URL points to tool or non-article page: ' . $path,
                ];
            }

            if (Str::startsWith($path, '/article/')) {
                return [
                    'status' => 'legacy_article_route',
                    'is_valid' => false,
                    'resolved' => $this->resolveCanonicalUrl(),
                    'issue' => 'Internal URL uses legacy /article/ prefix instead of /blog/',
                ];
            }

            if (basename($path) !== $this->slug) {
                return [
                    'status' => 'mismatched_slug',
                    'is_valid' => false,
                    'resolved' => $this->resolveCanonicalUrl(),
                    'issue' => 'Slug in canonical (' . basename($path) . ') does not match post slug (' . $this->slug . ')',
                ];
            }

            if ($host === 'www.cypherlab.in' || $scheme === 'http') {
                return [
                    'status' => 'inconsistent_protocol_or_subdomain',
                    'is_valid' => false,
                    'resolved' => $this->resolveCanonicalUrl(),
                    'issue' => 'Uses HTTP or www subdomain instead of https://cypherlab.in',
                ];
            }

            return [
                'status' => 'valid_internal_custom',
                'is_valid' => true,
                'resolved' => $this->resolveCanonicalUrl(),
                'issue' => null,
            ];
        }

        // Legitimate external syndication URL
        return [
            'status' => 'external_syndication',
            'is_valid' => true,
            'resolved' => $this->resolveCanonicalUrl(),
            'issue' => null,
        ];
    }

    /**
     * Relationship: A post belongs to a user (author).
     * Prefers author_id, falls back to legacy user_id.
     */
    public function author(): BelongsTo
    {
        $foreignKey = $this->author_id ? 'author_id' : 'user_id';
        return $this->belongsTo(User::class, $foreignKey)->withDefault(function ($user, $post) {
            $user->name = $post->author_name ?? config('site.developer.name', 'Brijesh Verma');
        });
    }

    /**
     * Relationship: A post belongs to the user who created it.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault();
    }

    /**
     * Display author name: historical snapshot -> profile -> user model -> site fallback.
     */
    public function getAuthorDisplayNameAttribute(): string
    {
        if (!empty($this->author_name)) {
            return $this->author_name;
        }

        if ($this->author && $this->author->authorProfile && !empty($this->author->authorProfile->full_name)) {
            return $this->author->authorProfile->full_name;
        }

        return $this->author->name ?? config('site.developer.name', 'Brijesh Verma');
    }

    /**
     * Display author title: historical snapshot -> profile -> site fallback.
     */
    public function getAuthorDisplayTitleAttribute(): string
    {
        if (!empty($this->author_title)) {
            return $this->author_title;
        }

        if ($this->author && $this->author->authorProfile && !empty($this->author->authorProfile->title)) {
            return $this->author->authorProfile->title;
        }

        return config('site.developer.title', 'Full-Stack Software Engineer & Technical Author');
    }

    /**
     * Display author bio: historical snapshot -> profile -> site fallback.
     */
    public function getAuthorDisplayBioAttribute(): string
    {
        if (!empty($this->author_bio)) {
            return $this->author_bio;
        }

        if ($this->author && $this->author->authorProfile && !empty($this->author->authorProfile->bio)) {
            return $this->author->authorProfile->bio;
        }

        return config('site.developer.bio', 'Full-Stack Software Engineer and technical content creator dedicated to building fast, private, and accessible developer software.');
    }

    /**
     * Display author avatar URL: historical snapshot -> profile -> null.
     */
    public function getAuthorDisplayAvatarAttribute(): ?string
    {
        if (!empty($this->author_avatar)) {
            if (Str::startsWith($this->author_avatar, ['http://', 'https://', '/'])) {
                return $this->author_avatar;
            }
            return asset('uploads/authors/' . $this->author_avatar);
        }

        if ($this->author && $this->author->authorProfile && !empty($this->author->authorProfile->avatar)) {
            return $this->author->authorProfile->avatar_url;
        }

        return null;
    }

    /**
     * Relationship: A post belongs to a category.
     * Ensure you have a BlogCategory model created.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }
}
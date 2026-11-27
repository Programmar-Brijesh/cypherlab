<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class AdminAuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'admin_audit_logs';

    protected $fillable = [
        'user_id',
        'target_user_id',
        'action',
        'details',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(['name' => 'System']);
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id')->withDefault(['name' => 'N/A']);
    }

    /**
     * Record an audit log entry.
     */
    public static function record(string $action, ?int $targetUserId = null, array $details = [], ?int $userId = null): self
    {
        $actorId = $userId ?? Auth::id() ?? (\Illuminate\Support\Facades\Session::get('user')->id ?? null);
        $ip = Request::ip();

        Log::info("Admin Audit [{$action}]: actor={$actorId}, target={$targetUserId}", $details);

        return self::create([
            'user_id' => $actorId,
            'target_user_id' => $targetUserId,
            'action' => $action,
            'details' => $details,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }
}

<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogger
{
    /**
     * Record an activity audit log entry safely.
     *
     * @param  array<string, mixed>|null  $properties
     */
    public static function record(
        string $module,
        string $action,
        string $description,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $subjectLabel = null,
        string $severity = 'info',
        ?array $properties = null,
        ?User $actor = null,
        ?Request $request = null,
    ): ActivityLog {
        $req = $request ?? request();
        $user = $actor ?? ($req?->user());

        $userAgent = $req?->userAgent();
        if (is_string($userAgent) && mb_strlen($userAgent) > 255) {
            $userAgent = mb_substr($userAgent, 0, 255);
        }

        return ActivityLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'System / Guest',
            'actor_username' => $user?->username,
            'actor_role' => $user?->role,
            'module' => $module,
            'action' => $action,
            'severity' => $severity,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_address' => $req?->ip(),
            'user_agent' => $userAgent,
            'created_at' => now(),
        ]);
    }
}

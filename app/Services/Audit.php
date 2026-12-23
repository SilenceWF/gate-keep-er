<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Audit
{
    /**
     * Append an entry to the audit trail. The subject is what the action was about: a person
     * (stored as target_user_id) or any other record (a request, a department…). The actor defaults
     * to the signed-in user.
     */
    public static function log(string $action, Model|int|null $subject = null, array $metadata = [], User|int|null $actor = null): AuditLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        $target = $subject instanceof User ? $subject->id : (is_int($subject) ? $subject : null);
        $subjectType = $subject instanceof Model && ! $subject instanceof User ? $subject->getMorphClass() : null;
        $subjectId = $subjectType ? $subject->getKey() : null;

        return DB::transaction(function () use ($action, $target, $subjectType, $subjectId, $metadata, $actor, $request) {
            $prev = AuditLog::query()->lockForUpdate()->latest('id')->value('hash');

            $row = [
                'actor_user_id' => $actor instanceof User ? $actor->id : ($actor ?? auth()->id()),
                'target_user_id' => $target,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'action' => $action,
                'metadata' => $metadata ?: null,
                'ip_address' => self::shorten($request?->ip()),
                'user_agent' => $request ? substr((string) $request->userAgent(), 0, 1000) : 'console',
                'created_at' => now()->utc()->format('Y-m-d H:i:s'),
            ];

            return AuditLog::create($row + ['prev_hash' => $prev, 'hash' => AuditLog::computeHash($prev, $row)]);
        });
    }

    /** Keeps the network, drops the machine: 203.0.113.77 → 203.0.113.0. */
    public static function shorten(?string $ip): ?string
    {
        $bytes = $ip ? @inet_pton($ip) : false;
        if ($bytes === false) {
            return null;
        }
        $keep = strlen($bytes) === 4 ? 3 : 6;

        return inet_ntop(substr($bytes, 0, $keep).str_repeat("\0", strlen($bytes) - $keep));
    }

    /** A short keyed code for an address, so repeated failures can be seen without storing it. */
    public static function fingerprint(string $value): string
    {
        return substr(hash_hmac('sha256', mb_strtolower($value), (string) config('app.key')), 0, 16);
    }

    /** Verify the hash chain. Returns the id of the first broken row, or null if intact. */
    public static function firstBrokenLink(): ?int
    {
        $prev = null;
        foreach (AuditLog::query()->orderBy('id')->cursor() as $log) {
            $expected = AuditLog::computeHash($prev, [
                'actor_user_id' => $log->actor_user_id,
                'target_user_id' => $log->target_user_id,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'action' => $log->action,
                'metadata' => $log->metadata,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ]);
            if ($log->prev_hash !== $prev || $log->hash !== $expected) {
                return $log->id;
            }
            $prev = $log->hash;
        }

        return null;
    }
}

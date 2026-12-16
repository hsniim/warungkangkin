<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AdminAuditLog extends Model
{
      public $timestamps = false;

      protected $fillable = [
            'user_id',
            'action',
            'auditable_type',
            'auditable_id',
            'old_values',
            'new_values',
            'ip_address',
            'user_agent',
            'created_at',
      ];

      protected $casts = [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
      ];

      public function user(): BelongsTo
      {
            return $this->belongsTo(User::class);
      }

      public static function record(
            string $action,
            Model|string $auditable,
            array $oldValues = [],
            array $newValues = [],
            ?int $actorId = null
      ): self {
            $type = $auditable instanceof Model ? $auditable->getMorphClass() : $auditable;
            $id = $auditable instanceof Model ? (string) $auditable->getKey() : '0';

            return self::create([
                  'user_id' => $actorId ?? Auth::id(),
                  'action' => $action,
                  'auditable_type' => $type,
                  'auditable_id' => $id,
                  'old_values' => empty($oldValues) ? null : $oldValues,
                  'new_values' => empty($newValues) ? null : $newValues,
                  'ip_address' => request()?->ip(),
                  'user_agent' => substr((string) request()?->userAgent(), 0, 255),
                  'created_at' => now(),
            ]);
      }
}
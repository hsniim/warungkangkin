<?php

namespace App\Models;

use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    protected $fillable = [
        'order_code',
        'access_token',
        'user_id',
        'customer_name',
        'customer_phone',
        'pickup_time_slot',
        'payment_method',
        'payment_status',
        'order_status',
        'cancellation_reason',
        'payment_proof_path',
        'payment_proof_disk',
        'total_amount',
        'notes',
        'expires_at',
        'overdue_notified_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->access_token)) {
                $order->access_token = Str::random(40);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isAccessibleBy(?User $user, ?string $token = null, array $sessionOrderCodes = []): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        if ($user && $this->user_id !== null && (int) $this->user_id === (int) $user->id) {
            return true;
        }

        if (in_array($this->order_code, $sessionOrderCodes, true)) {
            return true;
        }

        if ($token !== null && $token !== '' && $this->access_token !== null) {
            return hash_equals((string) $this->access_token, (string) $token);
        }

        return false;
    }

    /** Disk tempat file bukti bayar benar-benar berada (null bila tidak ada). */
    public function proofDisk(): ?string
    {
        $path = ltrim((string) $this->payment_proof_path, '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        foreach (array_unique([$this->payment_proof_disk ?: 'local', 'local', 'public']) as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public function deleteProofFile(): void
    {
        if ($disk = $this->proofDisk()) {
            Storage::disk($disk)->delete(ltrim((string) $this->payment_proof_path, '/'));
        }
    }
}
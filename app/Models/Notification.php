<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Notification extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'action_type',
        'resource_type',
        'resource_id',
        'actor_id',
        'actor_name',
        'actor_email',
        'action',
        'module',
        'record_id',
        'record_reference',
        'record_url',
        'total_amount',
        'payment_method',
        'customer_name',
        'items',
        'changes',
        'snapshot',
        'is_deleted',
        'title',
        'message',
        'data',
        'details',
        'amount',
        'receipt_id',
        'priority',
        'category',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'items' => 'array',
        'changes' => 'array',
        'snapshot' => 'array',
        'data' => 'array',
        'details' => 'array',
        'is_deleted' => 'boolean',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    // Relationships
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'notification_user')
            ->withPivot(['read_at', 'deleted_at'])
            ->withTimestamps();
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->whereDoesntHave('users', function ($q) use ($userId) {
            $q->where('user_id', $userId)->whereNotNull('deleted_at');
        });
    }

    public function scopeUnreadForUser($query, $userId)
    {
        return $query->whereDoesntHave('users', function ($q) use ($userId) {
            $q->where('user_id', $userId)->whereNotNull('read_at');
        });
    }

    // Per-user read tracking
    public function markAsReadBy($userId)
    {
        $pivot = $this->users()->where('user_id', $userId)->first();
        
        if ($pivot) {
            if (!$pivot->pivot->read_at) {
                $this->users()->updateExistingPivot($userId, ['read_at' => now()]);
            }
        } else {
            $this->users()->attach($userId, ['read_at' => now()]);
        }

        // Update global is_read flag on first read
        if (!$this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }

    public function reads()
{
    return $this->belongsToMany(User::class, 'notification_user')
        ->withPivot(['read_at', 'deleted_at'])
        ->wherePivotNotNull('read_at')
        ->withTimestamps();
}
    public function isReadBy($userId): bool
    {
        $pivot = $this->users()->where('user_id', $userId)->first();
        return $pivot && $pivot->pivot->read_at !== null;
    }

    public function softDeleteForUser($userId)
    {
        $pivot = $this->users()->where('user_id', $userId)->first();
        
        if ($pivot) {
            $this->users()->updateExistingPivot($userId, ['deleted_at' => now()]);
        } else {
            $this->users()->attach($userId, ['deleted_at' => now()]);
        }
    }

    public function getReadByUsers()
    {
        return $this->users()
            ->whereNotNull('notification_user.read_at')
            ->orderBy('notification_user.read_at', 'desc')
            ->get();
    }

    // Helpers
    public function getActionBadgeClass(): string
    {
        return match($this->action) {
            'created' => 'bg-green-100 text-green-700',
            'updated' => 'bg-blue-100 text-blue-700',
            'deleted' => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function getModuleBadgeClass(): string
    {
        return match($this->module) {
            'Invoice' => 'bg-purple-100 text-purple-700',
            'Income' => 'bg-emerald-100 text-emerald-700',
            'Expense' => 'bg-orange-100 text-orange-700',
            'Payroll' => 'bg-blue-100 text-blue-700',
            'Inventory' => 'bg-indigo-100 text-indigo-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function getActionIcon(): string
    {
        return match($this->action) {
            'created' => '<path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />',
            'updated' => '<path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />',
            'deleted' => '<path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />',
            default => '<path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />',
        };
    }

    public function hasNotificationChanges(): bool
    {
        return !empty($this->changes) && is_array($this->changes);
    }

    public function hasNotificationItems(): bool
    {
        return !empty($this->items) && is_array($this->items);
    }
}

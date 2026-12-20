<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const PRIORITIES = ['Niski', 'Normalny', 'Wysoki'];

    protected $fillable = ['user_id', 'title', 'description', 'status', 'assigned_to', 'priority'];

    protected $casts = ['assigned_to' => 'integer', 'user_id' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('created_at')->orderBy('id');
    }

    public function isVisibleTo(User $user): bool
    {
        return in_array($user->role, ['ADMIN', 'TECHNICIAN'], true)
            || ($user->role === 'USER' && $this->user_id === $user->id);
    }
}

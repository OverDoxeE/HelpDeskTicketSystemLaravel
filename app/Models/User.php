<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    protected $fillable = ['name', 'username', 'email', 'password', 'role'];

    protected $hidden = ['password'];

    public static function usernameRules(?User $user = null): array
    {
        return [
            'bail', 'required', 'string', 'min:3', 'max:30', 'regex:/\A[A-Za-z0-9._-]+\z/',
            Rule::unique('users', 'username')->ignore($user?->id),
        ];
    }

    public function setUsernameAttribute(string $username): void
    {
        $this->attributes['username'] = strtolower($username);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}

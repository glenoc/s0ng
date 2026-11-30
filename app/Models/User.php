<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'known_chords',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'known_chords' => 'array',
        'can_manage_users' => 'boolean',
        'can_manage_songs' => 'boolean',
        'can_transpose_songs' => 'boolean',
        'show_category_badges' => 'boolean',
    ];

    public function isSuperAdmin(): bool
    {
        return ($this->attributes['isSuperAdmin'] ?? null) == 1;
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->can_manage_users;
    }

    public function canManageSongs(): bool
    {
        return $this->isSuperAdmin() || $this->can_manage_songs;
    }

    public function canTransposeSongs(): bool
    {
        return $this->isSuperAdmin() || $this->can_transpose_songs;
    }

    public function transpositionSongs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'song_transpositions')
            ->select('songs.id')
            ->withPivot('semitones', 'capo');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInvitation extends Model
{
    protected $fillable = [
        'name',
        'email',
        'role',
        'position',
        'token_hash',
        'single_click',
        'duration_minutes',
        'invited_by',
        'expires_at',
        'clicked_at',
        'used_at',
        'revoked_at',
    ];

    protected $casts = [
        'single_click'     => 'boolean',
        'duration_minutes' => 'integer',
        'expires_at'       => 'datetime',
        'clicked_at'       => 'datetime',
        'used_at'          => 'datetime',
        'revoked_at'       => 'datetime',
    ];

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isClicked(): bool
    {
        return $this->clicked_at !== null;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isUsed()) {
            return 'Aktif / Digunakan';
        }
        if ($this->isRevoked()) {
            return 'Dibatalkan';
        }
        if ($this->isExpired()) {
            return 'Kedaluwarsa';
        }
        if ($this->isClicked()) {
            return $this->single_click ? 'Sudah Diklik (Menunggu Aktivasi)' : 'Aktif Sesuai Durasi';
        }
        return $this->single_click ? 'Menunggu Klik (1x Pakai)' : 'Aktif Sesuai Durasi';
    }

    public function getDurationLabelAttribute(): string
    {
        $mins = (int) ($this->duration_minutes ?: 60);
        if ($mins < 60) {
            return "{$mins} Menit";
        }
        if ($mins % 1440 === 0) {
            return ($mins / 1440) . ' Hari';
        }
        if ($mins % 60 === 0) {
            return ($mins / 60) . ' Jam';
        }
        return "{$mins} Menit";
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}

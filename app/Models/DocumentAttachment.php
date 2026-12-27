<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentAttachment extends Model
{
    protected $fillable = [
        'document_id',
        'user_id',
        'title',
        'description',
        'original_filename',
        'file_path',
        'verification_token',
        'original_hash',
        'sealed_hash',
        'chain_root_hash',
        'ed25519_signature',
        'public_key_fingerprint',
        'eternal_qr_payload',
        'page_lock_keys',
        'total_pages',
        'original_size_bytes',
        'compressed_size_bytes',
        'compression_method',
        'sealed_at',
    ];

    protected $casts = [
        'page_lock_keys'        => 'array',
        'total_pages'           => 'integer',
        'original_size_bytes'   => 'integer',
        'compressed_size_bytes' => 'integer',
        'sealed_at'             => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attachment) {
            if (empty($attachment->verification_token)) {
                $attachment->verification_token = (string) Str::uuid();
            }
        });
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope isolasi: Admin melihat semua lampiran, user non-admin melihat lampiran
     * pada dokumen yang dapat diaksesnya (milik sendiri atau kolaborasi).
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('document', fn ($q) => $q->visibleTo($user));
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $this->user_id === (int) $user->id) {
            return true;
        }

        return $this->document ? $this->document->isOwnedByOrAdmin($user) : false;
    }

    /**
     * Persentase penghematan kompresi file (0-100).
     */
    public function getCompressionSavingsPercentAttribute(): float
    {
        if ($this->original_size_bytes <= 0 || $this->compressed_size_bytes <= 0) {
            return 0.0;
        }

        $saved = max(0, $this->original_size_bytes - $this->compressed_size_bytes);
        return round(($saved / $this->original_size_bytes) * 100, 1);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getDownloadFileNameAttribute(): string
    {
        $parts = ['Lampiran'];

        if ($this->document && !empty($this->document->letter_number)) {
            $parts[] = str_replace(['/', '\\'], '-', trim((string) $this->document->letter_number));
        }

        $parts[] = trim((string) $this->title);

        $joined = implode(' - ', array_filter($parts));
        $clean = preg_replace('/[\\\\\/:\*\?"<>\|]+/', '-', $joined);
        $clean = preg_replace('/\s+/', ' ', (string) $clean);
        $clean = trim((string) $clean, " .-_");

        if (mb_strlen($clean) > 135) {
            $clean = rtrim(mb_substr($clean, 0, 135), " .-_");
        }

        return ($clean ?: 'Lampiran_YOTA_' . $this->id) . '.pdf';
    }
}

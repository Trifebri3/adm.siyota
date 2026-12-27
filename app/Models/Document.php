<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $fillable = [
        'user_id',
        'official_id',
        'title',
        'letter_number',
        'recipient',
        'doc_type',
        'original_file_path',
        'signed_file_path',
        'checksum',           // Hash file asli
        'hash_final',         // Hash setelah TTD (Kriptografi)
        'chain_root_hash',    // Root Hash rantai halaman (Page-Lock Chain)
        'ed25519_signature',  // Digital signature Ed25519 master dokumen
        'verification_token', // Digunakan di QR Code
        'pos_x',
        'pos_y',
        'qr_size',
        'total_pages',
        'original_size_bytes',
        'compressed_size_bytes',
        'watermark_text',
        'status'              // pending, ready_to_sign, signed, ultra_secret, rejected
    ];

    protected $casts = [
        'pos_x' => 'float',
        'pos_y' => 'float',
        'qr_size' => 'float',
        'total_pages' => 'integer',
        'original_size_bytes' => 'integer',
        'compressed_size_bytes' => 'integer',
    ];

    /**
     * Boot function untuk generate token verifikasi otomatis saat membuat dokumen baru
     */
    protected static function booted()
    {
        static::creating(function ($document) {
            $document->verification_token = Str::uuid()->toString();
        });
    }

    /**
     * Relasi ke pembuat/pemilik dokumen (untuk isolasi antar user)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke daftar user terdaftar yang diundang untuk TTD bersama pada dokumen ini.
     */
    public function collaborators()
    {
        return $this->hasMany(DocumentCollaborator::class)->with('user');
    }

    /**
     * Scope isolasi: Admin melihat semua dokumen, user non-admin melihat dokumen miliknya
     * SENDIRI + dokumen yang secara eksplisit mengundangnya untuk TTD bersama.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->orWhereHas('collaborators', fn ($c) => $c->where('user_id', $user->id));
        });
    }

    /**
     * Cek apakah user adalah pemilik dokumen atau Admin.
     */
    public function isOwnedByOrAdmin(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return (int) $this->user_id === (int) $user->id;
    }

    /**
     * Cek apakah user berhak membuka PDF Editor & menambahkan TTD (Pemilik, Admin, atau User Terdaftar yang Diundang).
     */
    public function canBeSignedBy(User $user): bool
    {
        if ($this->isOwnedByOrAdmin($user)) {
            return true;
        }

        return $this->collaborators()->where('user_id', $user->id)->exists();
    }

    /**
     * Relasi ke pejabat penandatangan
     */
    public function official()
    {
        return $this->belongsTo(Official::class);
    }

    /**
     * Helper untuk mengecek apakah dokumen sudah dimodifikasi (Integritas)
     */
    public function isValid()
    {
        if (!$this->signed_file_path) return false;

        $currentHash = hash_file('sha256', storage_path('app/public/' . $this->signed_file_path));
        return $currentHash === $this->hash_final;
    }
    public function encryption()
    {
        return $this->hasOne(DocumentEncryption::class);
    }

    /**
     * Relasi ke semua tanda tangan (Multi-TTD) pada dokumen ini.
     */
    public function signatures()
    {
        return $this->hasMany(DocumentSignature::class)->orderBy('page_number')->orderBy('id');
    }

    /**
     * Relasi ke semua lampiran PDF terverifikasi kriptografi yang terhubung ke surat ini.
     */
    public function attachments()
    {
        return $this->hasMany(DocumentAttachment::class)->latest();
    }

    /**
     * Persentase penghematan kompresi file (0-100).
     */
    public function getCompressionSavingsPercentAttribute(): ?float
    {
        if (!$this->original_size_bytes || !$this->compressed_size_bytes || $this->original_size_bytes <= 0) {
            return null;
        }
        return round((1 - ($this->compressed_size_bytes / $this->original_size_bytes)) * 100, 1);
    }

    /**
     * Helper untuk mengecek apakah dokumen sudah disegel secara kriptografi.
     */
    public function isSealed(): bool
    {
        return $this->encryption()->exists();
    }

    /**
     * Membangun nama file PDF yang rapi & aman: <<no surat>> - <<perihal>> - <<penerima>>.pdf
     */
    public function buildCleanFileName(?string $prefix = null, ?string $suffix = null): string
    {
        $parts = [];

        if (!empty($this->letter_number)) {
            $parts[] = str_replace(['/', '\\'], '-', trim((string) $this->letter_number));
        }

        if (!empty($this->title)) {
            $parts[] = trim((string) $this->title);
        }

        if (!empty($this->recipient)) {
            $firstLineRecipient = trim(preg_replace('/\s+/', ' ', (string) $this->recipient));
            if ($firstLineRecipient !== '') {
                $parts[] = $firstLineRecipient;
            }
        }

        $joined = implode(' - ', array_filter($parts));
        if ($joined === '') {
            $joined = 'Dokumen_YOTA_' . $this->id;
        }

        // Bersihkan karakter ilegal untuk nama file Windows & Linux
        $clean = preg_replace('/[\\\\\/:\*\?"<>\|]+/', '-', $joined);
        $clean = preg_replace('/\s+/', ' ', (string) $clean);
        $clean = trim((string) $clean, " .-_");

        if (mb_strlen($clean) > 135) {
            $clean = rtrim(mb_substr($clean, 0, 135), " .-_");
        }

        $name = ($prefix ? $prefix . '_' : '') . $clean . ($suffix ? '_' . $suffix : '');
        return $name . '.pdf';
    }

    public function getDownloadFileNameAttribute(): string
    {
        return $this->buildCleanFileName();
    }
}

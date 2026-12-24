<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEncryption extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'original_hash',
        'sealed_hash',
        'algorithm',
        'total_pages',
        'page_hashes',
        'page_lock_keys',
        'chain_root_hash',
        'ed25519_signature',
        'public_key_fingerprint',
        'sealed_at',
    ];

    /**
     * Cast attributes to specific types.
     */
    protected $casts = [
        'sealed_at' => 'datetime',
        'total_pages' => 'integer',
        'page_hashes' => 'array',
        'page_lock_keys' => 'array',
    ];

    /**
     * Relasi Balik ke Dokumen Utama.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * FUNGSI KRITIKAL: Cek Integritas File
     * Membandingkan file fisik saat ini dengan segel kriptografi di DB.
     * * @param string $currentFilePath Path lengkap ke file PDF yang ingin dicek
     * @return bool
     */
    public function verifyIntegrity(string $currentFilePath): bool
    {
        if (!file_exists($currentFilePath)) {
            return false;
        }

        // Hitung hash file fisik yang ada sekarang
        $currentFileHash = hash_file($this->algorithm, $currentFilePath);

        // Bandingkan dengan segel (sealed_hash) yang tersimpan di DB
        return hash_equals($this->sealed_hash, $currentFileHash);
    }
}

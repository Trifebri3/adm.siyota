<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrSignature extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'sticker_code',
        'mode',
        'document_number',
        'title',
        'recipient',
        'unit_name',
        'summary',
        'signer_name',
        'signer_position',
        'issued_date',
        'expires_at',
        'is_secret',
        'pin_hash',
        'ed25519_signature',
        'public_key_fingerprint',
        'status',
        'scan_count',
        'last_scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expires_at' => 'date',
            'is_secret' => 'boolean',
            'last_scanned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canonicalPayload(): string
    {
        return implode('|', [
            'YOTA-QR-STICKER-V1',
            $this->token,
            $this->sticker_code,
            $this->mode,
            (string) ($this->document_number ?? ''),
            $this->title,
            (string) ($this->recipient ?? ''),
            $this->issued_date?->format('Y-m-d') ?? '',
            $this->signer_name,
            (string) ($this->signer_position ?? ''),
        ]);
    }
}

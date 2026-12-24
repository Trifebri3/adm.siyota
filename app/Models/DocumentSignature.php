<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DocumentSignature extends Model
{
    protected $fillable = [
        'document_id',
        'official_id',
        'signed_by_user_id',
        'signer_label',
        'page_number',
        'pos_x',
        'pos_y',
        'qr_size',
        'signature_uuid',
        'eternal_qr_payload',
        'ed25519_signature',
        'signed_at',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'pos_x' => 'float',
        'pos_y' => 'float',
        'qr_size' => 'float',
        'signed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (DocumentSignature $signature) {
            if (empty($signature->signature_uuid)) {
                $signature->signature_uuid = (string) Str::uuid();
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function official(): BelongsTo
    {
        return $this->belongsTo(Official::class);
    }

    public function signerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_user_id');
    }
}

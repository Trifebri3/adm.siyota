<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Official extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'position',
        'signature_img',
        'stamp_img'
    ];

    protected static function booted(): void
    {
        static::creating(function (Official $official) {
            if ($official->signature_img === null) {
                $official->signature_img = '';
            }
        });
    }

    /**
     * Relasi balik ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke dokumen-dokumen yang dia tandatangani
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Helper untuk mendapatkan URL gambar TTD yang bisa diakses
     */
    public function getSignatureUrlAttribute()
    {
        return Storage::url($this->signature_img);
    }
}

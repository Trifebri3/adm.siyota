<?php

namespace App\Services;

class SignatureService
{
    /**
     * Membuat Hash unik berdasarkan isi dokumen dan data pejabat.
     * Ini yang membuat dokumen tidak bisa diduplikat/dimanipulasi.
     */
    public static function generateChecksum($filePath, $officialId)
    {
        $fileHash = hash_file('sha256', $filePath);
        $salt = "NGO_SECRET_KEY_2026"; // Gunakan key unik Anda

        return hash('sha256', $fileHash . $officialId . $salt);
    }
}
